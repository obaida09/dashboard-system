"""
وحدة قاعدة البيانات الاحترافية (SQLite WAL) المشتركة بين Laravel و Python.
التحسينات:
- تهيئة WAL مرة واحدة عند التشغيل وكاش لأعمدة الجداول لتقليل I/O ومنع أقفال SQLite.
- فصل عمليات التنظيف عن القراءة الدورية (Zero Writes during Read).
- فحص تغيّر نسخة القاعدة قبل إعادة تحميل البصمات (Smart Versioning).
- تطهير البصمات الملوثة بخوارزمية Medoid بدلاً من الاعتماد على أول صورة.
- حساب مدة التواجد الفعلية المتراكمة وحماية حالة المجاز (excused) ومنع تصادم الأرقام المؤقتة.
"""
import os
import sys
import uuid
import sqlite3
import threading
from contextlib import contextmanager
from datetime import datetime, timezone, timedelta
from pathlib import Path
import numpy as np

os.environ["PYTHONIOENCODING"] = "utf-8"
try:
    if hasattr(sys.stdout, "reconfigure"):
        sys.stdout.reconfigure(encoding="utf-8", errors="replace")
    if hasattr(sys.stderr, "reconfigure"):
        sys.stderr.reconfigure(encoding="utf-8", errors="replace")
except Exception:
    pass

import settings as config

# ضبط فرق التوقيت ليتطابق مع APP_TIMEZONE في Laravel (3 لبغداد، أو 0 إذا كان Laravel يخزن UTC)
DB_TZ_OFFSET_HOURS = float(getattr(config, "DB_TIMEZONE_OFFSET_HOURS", 3))
APP_TZ = timezone(timedelta(hours=DB_TZ_OFFSET_HOURS))

# كاش لأسماء أعمدة الجداول لتجنب استعلام PRAGMA table_info في كل عملية
_TABLE_COLUMNS_CACHE: dict[str, set[str]] = {}
_CACHE_LOCK = threading.Lock()


def app_now() -> datetime:
    """الوقت الحالي متوافقاً مع توقيت قاعدة البيانات."""
    return datetime.now(APP_TZ).replace(tzinfo=None)


# الحفاظ على الاسم القديم للتوافق الخلفي
baghdad_now = app_now


# ==============================================================================
# 1. التهيئة والاتصال الآمن
# ==============================================================================
def _db_path() -> Path:
    path = Path(getattr(config, "DB_PATH", "database.sqlite"))
    path.parent.mkdir(parents=True, exist_ok=True)
    return path


def init_database() -> None:
    """تفعيل وضع WAL مرة واحدة فقط عند بدء تشغيل المحرك لتجنب الكتابة المتكررة على الهيدر."""
    conn = sqlite3.connect(str(_db_path()), timeout=15.0)
    try:
        conn.execute("PRAGMA busy_timeout = 15000;")
        conn.execute("PRAGMA journal_mode = WAL;")
        conn.execute("PRAGMA synchronous = NORMAL;")
        conn.execute("PRAGMA foreign_keys = ON;")
        conn.commit()
    finally:
        conn.close()


@contextmanager
def connect():
    """فتح اتصال خفيف وآمن مع ضمان الإغلاق الصريح."""
    conn = sqlite3.connect(str(_db_path()), timeout=15.0, check_same_thread=False)
    conn.row_factory = sqlite3.Row
    try:
        conn.execute("PRAGMA busy_timeout = 15000;")
        conn.execute("PRAGMA foreign_keys = ON;")
        yield conn
    except Exception:
        conn.rollback()
        raise
    finally:
        conn.close()


def _get_table_columns(conn: sqlite3.Connection, table_name: str) -> set[str]:
    """جلب أسماء الأعمدة من الكاش أو قراءتها مرة واحدة فقط."""
    with _CACHE_LOCK:
        cached = _TABLE_COLUMNS_CACHE.get(table_name)
    if cached is not None:
        return cached

    rows = conn.execute(f"PRAGMA table_info({table_name})").fetchall()
    cols = {row["name"] for row in rows}
    with _CACHE_LOCK:
        _TABLE_COLUMNS_CACHE[table_name] = cols
    return cols


# ==============================================================================
# 2. التنظيف عند بدء التشغيل فقط (Startup Sanitizers)
# ==============================================================================
def cleanup_empty_default_students() -> int:
    """حذف الطلاب الافتراضيين الفارغين (بدون أي بصمة) مرة واحدة عند التشغيل."""
    try:
        with connect() as conn:
            conn.execute(
                """
                DELETE FROM attendances
                WHERE student_id IN (
                    SELECT id FROM students
                    WHERE name LIKE 'طالب_%'
                      AND id NOT IN (SELECT DISTINCT student_id FROM face_samples)
                )
                """
            )
            cur = conn.execute(
                """
                DELETE FROM students
                WHERE name LIKE 'طالب_%'
                  AND id NOT IN (SELECT DISTINCT student_id FROM face_samples)
                """
            )
            conn.commit()
            return int(cur.rowcount or 0)
    except Exception as e:
        print(f"[DB Warning] cleanup_empty_default_students: {e}")
        return 0


def cleanup_orphaned_samples() -> int:
    """حذف أي بصمات يتيمة لطلاب تم حذفهم من جدول students (مرة واحدة عند التشغيل)."""
    try:
        with connect() as conn:
            cur = conn.execute(
                "DELETE FROM face_samples WHERE student_id NOT IN (SELECT id FROM students)"
            )
            conn.commit()
            return int(cur.rowcount or 0)
    except Exception as e:
        print(f"[DB Warning] cleanup_orphaned_samples: {e}")
        return 0


def clean_polluted_samples_medoid(min_self_sim: float = 0.42) -> int:
    """
    فحص عينات كل طالب باستخدام خوارزمية Medoid (العينة الأكثر توافقاً مع بقية العينات)
    بدلاً من أول عينة؛ لا يتم الحذف إلا إذا كان لدى الطالب 3 عينات فأكثر وكانت العينة دخيلة بشكل قاطع.
    """
    try:
        with connect() as conn:
            rows = conn.execute(
                "SELECT id, student_id, embedding FROM face_samples ORDER BY id ASC"
            ).fetchall()

            by_student: dict[int, list[tuple[int, np.ndarray]]] = {}
            for r in rows:
                raw = r["embedding"]
                if not raw:
                    continue
                vec = np.frombuffer(raw, dtype=np.float32).copy()
                if vec.shape == (512,):
                    norm = float(np.linalg.norm(vec))
                    if norm > 1e-8:
                        vec /= norm
                        by_student.setdefault(int(r["student_id"]), []).append((int(r["id"]), vec))

            to_delete: list[int] = []
            for sid, items in by_student.items():
                # إذا كانت عينتان فقط لا يمكن الجزم أيهما الصحيحة فنتركها للمراجعة البشرية
                if len(items) < 3:
                    continue

                mat = np.vstack([v for _, v in items]).astype(np.float32)
                sim_matrix = mat @ mat.T
                # الـ Medoid هو العينة ذات أعلى متوسط تشابه مع بقية عينات نفس الطالب
                medoid_idx = int(np.argmax(np.mean(sim_matrix, axis=1)))
                sims_to_medoid = sim_matrix[medoid_idx]

                for idx, (sample_id, _) in enumerate(items):
                    if idx != medoid_idx and float(sims_to_medoid[idx]) < min_self_sim:
                        to_delete.append(sample_id)

            if to_delete:
                placeholders = ", ".join("?" for _ in to_delete)
                conn.execute(f"DELETE FROM face_samples WHERE id IN ({placeholders})", to_delete)
                conn.commit()
                return len(to_delete)
    except Exception as e:
        print(f"[DB Warning] clean_polluted_samples_medoid: {e}")
    return 0


# ==============================================================================
# 3. حالة المحاضرة ومصدر الكاميرا وبصمة التغيير (Versioning)
# ==============================================================================
def has_running_lecture() -> bool:
    """التحقق من وجود محاضرة جارية (يعيد False بأمان عند حدوث خطأ)."""
    try:
        with connect() as conn:
            row = conn.execute(
                "SELECT 1 FROM lectures WHERE status = 'running' LIMIT 1"
            ).fetchone()
            return row is not None
    except Exception as e:
        print(f"[DB Warning] has_running_lecture error: {e}")
        return False


def get_running_lecture_info() -> dict | None:
    """جلب بيانات المحاضرة الجارية حالياً."""
    try:
        with connect() as conn:
            row = conn.execute(
                """
                SELECT id, department_id, stage_id, started_at, created_at, grace_period_minutes
                FROM lectures
                WHERE status = 'running'
                ORDER BY id DESC LIMIT 1
                """
            ).fetchone()
            return dict(row) if row else None
    except Exception:
        return None


def get_active_camera_source() -> int | str:
    """جلب مصدر الكاميرا من القاعة المرتبطة بالمحاضرة الجارية."""
    default_src = getattr(config, "CAMERA_SOURCE", 0)
    try:
        with connect() as conn:
            lecture_cols = _get_table_columns(conn, "lectures")
            if "classroom_id" in lecture_cols:
                row = conn.execute(
                    """
                    SELECT c.camera_source
                    FROM lectures l
                    INNER JOIN classrooms c ON c.id = l.classroom_id
                    WHERE l.status = 'running'
                    ORDER BY l.id DESC
                    LIMIT 1
                    """
                ).fetchone()
                if row and row["camera_source"] is not None:
                    src = str(row["camera_source"]).strip()
                    if src != "":
                        return int(src) if src.isdigit() else src
    except Exception as e:
        print(f"[DB Warning] get_active_camera_source fallback: {e}")

    if isinstance(default_src, str) and default_src.strip().isdigit():
        return int(default_src.strip())
    return default_src


def get_gallery_version() -> tuple:
    """
    استعلام خفيف جداً لاكتشاف هل طرأ تعديل على الطلاب أو البصمات أو المحاضرة الجارية
    قبل إعادة تحميل كل المصفوفات من القرص.
    """
    try:
        with connect() as conn:
            s_cols = _get_table_columns(conn, "students")
            if "updated_at" in s_cols:
                s_row = conn.execute(
                    "SELECT COUNT(*), COALESCE(MAX(id), 0), COALESCE(MAX(updated_at), '') FROM students"
                ).fetchone()
                s_sig = (int(s_row[0]), int(s_row[1]), str(s_row[2]))
            else:
                s_row = conn.execute("SELECT COUNT(*), COALESCE(MAX(id), 0) FROM students").fetchone()
                s_sig = (int(s_row[0]), int(s_row[1]), "")

            f_row = conn.execute("SELECT COUNT(*), COALESCE(MAX(id), 0) FROM face_samples").fetchone()
            f_sig = (int(f_row[0]), int(f_row[1]))

            l_row = conn.execute(
                "SELECT id, department_id, stage_id FROM lectures WHERE status = 'running' ORDER BY id DESC LIMIT 1"
            ).fetchone()
            l_sig = (int(l_row["id"]), l_row["department_id"], l_row["stage_id"]) if l_row else None

            return (s_sig, f_sig, l_sig)
    except Exception:
        return ()


# ==============================================================================
# 4. تحميل البصمات المفهرسة للبحث المصفوفي السريع (Vectorized Gallery)
# ==============================================================================
def list_students() -> list[dict]:
    with connect() as conn:
        rows = conn.execute("SELECT * FROM students ORDER BY id ASC").fetchall()
        return [dict(r) for r in rows]


def load_gallery() -> tuple[np.ndarray, np.ndarray]:
    """قراءة صرفة (Read-Only) لجميع البصمات مرتبة حسب student_id؛ ترفع الاستثناء عند قفل القاعدة."""
    with connect() as conn:
        rows = conn.execute(
            """
            SELECT fs.student_id, fs.embedding
            FROM face_samples fs
            INNER JOIN students s ON s.id = fs.student_id
            ORDER BY fs.student_id ASC, fs.id ASC
            """
        ).fetchall()

    if not rows:
        return np.empty((0, 512), dtype=np.float32), np.empty((0,), dtype=np.int64)

    embs = []
    ids = []
    for r in rows:
        raw_emb = r["embedding"]
        if raw_emb is None:
            continue
        vec = np.frombuffer(raw_emb, dtype=np.float32).copy()
        if vec.shape == (512,):
            norm = float(np.linalg.norm(vec))
            if norm > 1e-8:
                vec /= norm
                embs.append(vec)
                ids.append(int(r["student_id"]))

    if not embs:
        return np.empty((0, 512), dtype=np.float32), np.empty((0,), dtype=np.int64)

    return np.vstack(embs).astype(np.float32), np.array(ids, dtype=np.int64)


def _load_all_sample_counts(conn: sqlite3.Connection) -> dict[int, dict[str, int]]:
    """تحميل أعداد العينات لكل طالب ومستوى مسافة في استعلام واحد بدل استعلام لكل طالب."""
    levels = tuple(getattr(config, "LEVELS", ("near", "medium", "far")))
    cols = _get_table_columns(conn, "face_samples")
    level_col = "level" if "level" in cols else ("distance_level" if "distance_level" in cols else None)
    counts: dict[int, dict[str, int]] = {}

    if not level_col:
        return counts

    rows = conn.execute(
        f"SELECT student_id, {level_col} AS lvl, COUNT(*) AS cnt FROM face_samples GROUP BY student_id, {level_col}"
    ).fetchall()
    for r in rows:
        sid = int(r["student_id"])
        if sid not in counts:
            counts[sid] = {lvl: 0 for lvl in levels}
        if r["lvl"] in counts[sid]:
            counts[sid][r["lvl"]] = int(r["cnt"])
    return counts


def load_smart_gallery() -> dict:
    """
    تحميل البصمات مرتبة ومفهرسة مسبقاً لـ np.maximum.reduceat،
    مع Centroids متوازية بالترتيب، وطلاب المرحلة، وأعداد العينات المحدّثة دائماً.
    """
    embs, ids = load_gallery()
    lecture = get_running_lecture_info()
    lec_id = int(lecture["id"]) if lecture else None
    lec_dept = lecture.get("department_id") if lecture else None
    lec_stage = lecture.get("stage_id") if lecture else None

    students = list_students()
    student_names: dict[int, str] = {}
    stage_student_ids: set[int] = set()

    for s in students:
        sid = int(s["id"])
        student_names[sid] = s["name"]
        s_dept = s.get("department_id")
        s_stage = s.get("stage_id")
        if (lec_dept is None or s_dept is None or s_dept == lec_dept) and (
            lec_stage is None or s_stage is None or s_stage == lec_stage
        ):
            stage_student_ids.add(sid)

    try:
        with connect() as conn:
            sample_counts = _load_all_sample_counts(conn)
    except Exception:
        sample_counts = {}

    if len(ids) > 0:
        unique_ids, start_indices = np.unique(ids, return_index=True)
        centroid_list = []
        end_indices = list(start_indices[1:]) + [len(ids)]
        for st, en in zip(start_indices, end_indices):
            mean_vec = np.mean(embs[st:en], axis=0)
            norm = float(np.linalg.norm(mean_vec))
            if norm > 1e-8:
                mean_vec /= norm
            centroid_list.append(mean_vec.astype(np.float32))
        c_embs_arr = np.vstack(centroid_list).astype(np.float32)
    else:
        unique_ids = np.empty((0,), dtype=np.int64)
        start_indices = np.empty((0,), dtype=np.int64)
        c_embs_arr = np.empty((0, 512), dtype=np.float32)

    return {
        "embs": embs,
        "ids": ids,
        "unique_ids": unique_ids,
        "start_indices": start_indices,
        "centroid_embs": c_embs_arr,
        "centroid_ids": unique_ids,
        "student_names": student_names,
        "stage_student_ids": stage_student_ids,
        "sample_counts": sample_counts,
        "running_lecture_id": lec_id,
    }


# توافق خلفي مع الاسم القديم إن كان مستخدماً في سكربت آخر
load_Smart_gallery = load_smart_gallery


def count_samples_by_level(student_id: int) -> dict[str, int]:
    levels = getattr(config, "LEVELS", ("near", "medium", "far"))
    counts = {lvl: 0 for lvl in levels}
    try:
        with connect() as conn:
            all_counts = _load_all_sample_counts(conn)
            return all_counts.get(int(student_id), counts)
    except Exception:
        return counts


# ==============================================================================
# 5. التسجيل الذري الآمن (Atomic Registration + UUID + File Rollback)
# ==============================================================================
def _insert_sample_in_conn(
    conn: sqlite3.Connection,
    student_id: int,
    embedding: np.ndarray,
    image_path: str,
    level: str,
    face_width: int,
    now_str: str,
) -> None:
    emb_bytes = np.asarray(embedding, dtype=np.float32).tobytes()
    cols = _get_table_columns(conn, "face_samples")

    insert_data = {
        "student_id": int(student_id),
        "embedding": emb_bytes,
    }
    if "image_path" in cols:
        insert_data["image_path"] = image_path
    if "img_path" in cols:
        insert_data["img_path"] = image_path
    if "level" in cols:
        insert_data["level"] = level
    if "distance_level" in cols:
        insert_data["distance_level"] = level
    if "face_width" in cols:
        insert_data["face_width"] = int(face_width)
    if "created_at" in cols:
        insert_data["created_at"] = now_str
    if "updated_at" in cols:
        insert_data["updated_at"] = now_str

    cols_str = ", ".join(insert_data.keys())
    placeholders = ", ".join("?" for _ in insert_data)
    conn.execute(
        f"INSERT INTO face_samples ({cols_str}) VALUES ({placeholders})",
        list(insert_data.values()),
    )

    student_cols = _get_table_columns(conn, "students")
    if "avatar_path" in student_cols:
        conn.execute(
            "UPDATE students SET avatar_path = COALESCE(avatar_path, ?) WHERE id = ?",
            (image_path, int(student_id)),
        )
    if "photo_path" in student_cols:
        conn.execute(
            "UPDATE students SET photo_path = COALESCE(photo_path, ?) WHERE id = ?",
            (image_path, int(student_id)),
        )


def register_student_with_sample(
    embedding: np.ndarray,
    crop_bgr: np.ndarray,
    level: str,
    face_width: int,
    faces_dir: Path,
) -> tuple[int, str, str]:
    """إنشاء طالب جديد مع بصمته في معاملة ذرية واحدة + رقم مؤقت فريد (UUID) وتراجع عن الصورة عند الفشل."""
    import cv2

    now_str = app_now().strftime("%Y-%m-%d %H:%M:%S")
    prefix = getattr(config, "DEFAULT_NAME_PREFIX", "طالب_")
    temp_uid = f"TMP-{uuid.uuid4().hex[:10].upper()}"
    written_file: Path | None = None

    try:
        with connect() as conn:
            lecture = conn.execute(
                "SELECT id, department_id, stage_id FROM lectures WHERE status = 'running' ORDER BY id DESC LIMIT 1"
            ).fetchone()

            dept_id = lecture["department_id"] if lecture else None
            stage_id = lecture["stage_id"] if lecture else None

            if dept_id is None:
                dept_row = conn.execute("SELECT id FROM departments LIMIT 1").fetchone()
                dept_id = dept_row["id"] if dept_row else None
            if stage_id is None:
                stage_row = conn.execute("SELECT id FROM stages LIMIT 1").fetchone()
                stage_id = stage_row["id"] if stage_row else None

            student_cols = _get_table_columns(conn, "students")
            insert_data = {"name": "طالب_مؤقت"}
            if "university_id" in student_cols:
                insert_data["university_id"] = temp_uid
            if "student_code" in student_cols:
                insert_data["student_code"] = temp_uid
            if "department_id" in student_cols and dept_id is not None:
                insert_data["department_id"] = dept_id
            if "stage_id" in student_cols and stage_id is not None:
                insert_data["stage_id"] = stage_id
            if "study_type" in student_cols:
                insert_data["study_type"] = "morning"
            if "is_default" in student_cols:
                insert_data["is_default"] = 1
            if "is_active" in student_cols:
                insert_data["is_active"] = 1
            if "created_at" in student_cols:
                insert_data["created_at"] = now_str
            if "updated_at" in student_cols:
                insert_data["updated_at"] = now_str

            cols_str = ", ".join(insert_data.keys())
            placeholders = ", ".join("?" for _ in insert_data)
            cur = conn.execute(
                f"INSERT INTO students ({cols_str}) VALUES ({placeholders})",
                list(insert_data.values()),
            )
            sid = int(cur.lastrowid)
            final_name = f"{prefix}{sid:04d}"
            conn.execute("UPDATE students SET name = ? WHERE id = ?", (final_name, sid))

            folder_name = str(sid)
            student_dir = Path(faces_dir) / folder_name / "images"
            student_dir.mkdir(parents=True, exist_ok=True)
            filename = f"{level}_{uuid.uuid4().hex[:8]}.jpg"
            full_path = student_dir / filename

            if not cv2.imwrite(str(full_path), crop_bgr):
                raise RuntimeError(f"Failed to write face image: {full_path}")
            written_file = full_path

            rel_image_path = f"faces/{folder_name}/images/{filename}"
            _insert_sample_in_conn(conn, sid, embedding, rel_image_path, level, face_width, now_str)
            conn.commit()
            return sid, final_name, rel_image_path
    except Exception:
        if written_file and written_file.exists():
            try:
                written_file.unlink()
            except Exception:
                pass
        raise


def add_sample(
    student_id: int,
    embedding: np.ndarray,
    image_path: str,
    level: str,
    face_width: int,
) -> None:
    now_str = app_now().strftime("%Y-%m-%d %H:%M:%S")
    with connect() as conn:
        _insert_sample_in_conn(conn, student_id, embedding, image_path, level, face_width, now_str)
        conn.commit()


# ==============================================================================
# 6. تسجيل الحضور اللحظي وحساب "مدة التواجد الفعلية المتراكمة"
# ==============================================================================
def _parse_clean_datetime(raw_val) -> datetime | None:
    if not raw_val:
        return None
    try:
        s = str(raw_val).strip()
        if s.endswith("Z"):
            dt = datetime.fromisoformat(s.replace("Z", "+00:00"))
            return dt.astimezone(APP_TZ).replace(tzinfo=None)
        if "+" in s[10:] or (len(s) > 19 and "-" in s[19:]):
            dt = datetime.fromisoformat(s)
            return dt.astimezone(APP_TZ).replace(tzinfo=None)
        clean = s.replace("T", " ").split(".")[0].strip()
        return datetime.strptime(clean, "%Y-%m-%d %H:%M:%S")
    except Exception:
        return None


def get_student_attendance_minutes(lecture_id: int, student_id: int) -> int:
    """استرجاع دقائق التواجد المخزنة حالياً في القاعدة لمواصلة العد عند إعادة تشغيل المحرك."""
    try:
        with connect() as conn:
            att_cols = _get_table_columns(conn, "attendances")
            dur_col = (
                "total_minutes"
                if "total_minutes" in att_cols
                else ("duration_minutes" if "duration_minutes" in att_cols else None)
            )
            if not dur_col:
                return 0
            row = conn.execute(
                f"SELECT {dur_col} FROM attendances WHERE lecture_id = ? AND student_id = ?",
                (lecture_id, student_id),
            ).fetchone()
            return int(row[0] or 0) if row else 0
    except Exception:
        return 0


def record_live_attendance(
    student_id: int,
    similarity: float,
    accumulated_minutes: int | None = None,
) -> None:
    """
    تحديث سجل حضور الطالب بأمان:
    - يحافظ على حالة المجاز (excused) ولا يستبدلها.
    - يعتمد الدقائق المتراكمة الفعلية (accumulated_minutes) بدل الطرح المباشر الذي يضلل عند مغادرة القاعة.
    - محمي ضد التزامن مع Laravel (IntegrityError Retry).
    """
    with connect() as conn:
        lecture = conn.execute(
            """
            SELECT id, department_id, stage_id, started_at, created_at, grace_period_minutes
            FROM lectures
            WHERE status = 'running'
            ORDER BY id DESC LIMIT 1
            """
        ).fetchone()

        if not lecture:
            return

        lecture_id = int(lecture["id"])
        lec_dept = lecture["department_id"]
        lec_stage = lecture["stage_id"]
        grace_minutes = int(lecture["grace_period_minutes"] or 15)

        student = conn.execute("SELECT * FROM students WHERE id = ?", (student_id,)).fetchone()
        if not student:
            return

        student_cols = _get_table_columns(conn, "students")
        if "department_id" in student_cols and "stage_id" in student_cols:
            if student["department_id"] is None or student["stage_id"] is None:
                conn.execute(
                    """
                    UPDATE students
                    SET department_id = COALESCE(department_id, ?),
                        stage_id = COALESCE(stage_id, ?)
                    WHERE id = ?
                    """,
                    (lec_dept, lec_stage, student_id),
                )

        now = app_now()
        now_str = now.strftime("%Y-%m-%d %H:%M:%S")
        started_dt = _parse_clean_datetime(lecture["started_at"] or lecture["created_at"])
        minutes_elapsed = (now - started_dt).total_seconds() / 60.0 if started_dt else 0.0
        new_status = "present" if minutes_elapsed <= grace_minutes else "late"

        att_cols = _get_table_columns(conn, "attendances")

        def _update_existing(existing_row: sqlite3.Row) -> None:
            current_status = str(existing_row["status"] or "").lower()
            # احترام قرار المشرف إذا كان الطالب مجازاً (excused)
            if current_status == "excused":
                return

            updates = {}
            first_seen_raw = (
                existing_row["first_seen_at"]
                if "first_seen_at" in att_cols and existing_row["first_seen_at"]
                else None
            )

            if current_status == "absent" or not first_seen_raw:
                if current_status == "absent":
                    updates["status"] = new_status
                if "first_seen_at" in att_cols and not existing_row["first_seen_at"]:
                    updates["first_seen_at"] = now_str
                if "check_in_at" in att_cols and not existing_row["check_in_at"]:
                    updates["check_in_at"] = now_str
                if "entry_time" in att_cols and not existing_row["entry_time"]:
                    updates["entry_time"] = now_str
                if "recorded_by" in att_cols:
                    updates["recorded_by"] = "ai_camera"

            # حساب الدقائق المتراكمة الفعلية بدقة (لا تزيد إذا غادر الطالب القاعة ورجع)
            old_mins = 0
            for col in ("total_minutes", "duration_minutes", "stay_duration"):
                if col in att_cols and existing_row[col]:
                    old_mins = max(old_mins, int(existing_row[col]))

            if accumulated_minutes is not None:
                duration_mins = max(1, old_mins, int(accumulated_minutes))
            else:
                last_dt = _parse_clean_datetime(
                    existing_row["last_seen_at"] if "last_seen_at" in att_cols else None
                )
                if last_dt is not None:
                    gap_sec = (now - last_dt).total_seconds()
                    # إضافة الوقت فقط إذا كان الطالب ما يزال متواجداً (فجوة أقل من 3 دقائق)
                    added = int(gap_sec // 60) if 0 < gap_sec <= 180 else 0
                    duration_mins = max(1, old_mins + added)
                else:
                    duration_mins = max(1, old_mins)

            if "total_minutes" in att_cols:
                updates["total_minutes"] = duration_mins
            if "duration_minutes" in att_cols:
                updates["duration_minutes"] = duration_mins
            if "stay_duration" in att_cols:
                updates["stay_duration"] = duration_mins
            if "last_seen_at" in att_cols:
                updates["last_seen_at"] = now_str
            if "similarity_score" in att_cols:
                old_sim = float(existing_row["similarity_score"] or 0.0)
                updates["similarity_score"] = max(old_sim, float(similarity))
            if "updated_at" in att_cols:
                updates["updated_at"] = now_str

            if updates:
                set_clause = ", ".join(f"{k} = ?" for k in updates.keys())
                values = list(updates.values()) + [existing_row["id"]]
                conn.execute(f"UPDATE attendances SET {set_clause} WHERE id = ?", values)
                conn.commit()

        existing = conn.execute(
            "SELECT * FROM attendances WHERE lecture_id = ? AND student_id = ?",
            (lecture_id, student_id),
        ).fetchone()

        if existing:
            _update_existing(existing)
            return

        insert_data = {
            "lecture_id": lecture_id,
            "student_id": student_id,
            "status": new_status,
        }
        init_mins = max(1, int(accumulated_minutes or 1))
        if "first_seen_at" in att_cols:
            insert_data["first_seen_at"] = now_str
        if "check_in_at" in att_cols:
            insert_data["check_in_at"] = now_str
        if "entry_time" in att_cols:
            insert_data["entry_time"] = now_str
        if "last_seen_at" in att_cols:
            insert_data["last_seen_at"] = now_str
        if "total_minutes" in att_cols:
            insert_data["total_minutes"] = init_mins
        if "duration_minutes" in att_cols:
            insert_data["duration_minutes"] = init_mins
        if "stay_duration" in att_cols:
            insert_data["stay_duration"] = init_mins
        if "similarity_score" in att_cols:
            insert_data["similarity_score"] = float(similarity)
        if "recorded_by" in att_cols:
            insert_data["recorded_by"] = "ai_camera"
        if "created_at" in att_cols:
            insert_data["created_at"] = now_str
        if "updated_at" in att_cols:
            insert_data["updated_at"] = now_str

        cols_str = ", ".join(insert_data.keys())
        placeholders = ", ".join("?" for _ in insert_data)
        try:
            conn.execute(
                f"INSERT INTO attendances ({cols_str}) VALUES ({placeholders})",
                list(insert_data.values()),
            )
            conn.commit()
        except sqlite3.IntegrityError:
            # في حال أضاف Laravel السجل في نفس اللحظة نتحول إلى التحديث
            conn.rollback()
            retry_row = conn.execute(
                "SELECT * FROM attendances WHERE lecture_id = ? AND student_id = ?",
                (lecture_id, student_id),
            ).fetchone()
            if retry_row:
                _update_existing(retry_row)
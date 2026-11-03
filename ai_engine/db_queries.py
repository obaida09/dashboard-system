"""دوال التعامل مع قاعدة البيانات المشتركة مع Laravel (إضافة، جلب، وتسجيل حضور)."""
import sqlite3
from contextlib import contextmanager
import numpy as np
import settings as config


@contextmanager
def connect():
    conn = sqlite3.connect(config.DB_PATH, timeout=10.0)
    conn.row_factory = sqlite3.Row
    conn.execute("PRAGMA journal_mode = WAL;")
    conn.execute("PRAGMA foreign_keys = ON;")
    try:
        yield conn
        conn.commit()
    finally:
        conn.close()


# ---------- الطلاب ----------
def add_student() -> tuple[int, str]:
    """ينشئ طالباً جديداً باسم افتراضي (طالب_0001 ...) متوافقاً مع جدول لارافل."""
    with connect() as conn:
        cur = conn.execute(
            """INSERT INTO students (name, is_default, study_type, created_at, updated_at)
               VALUES ('', 1, 'morning', datetime('now', 'localtime'), datetime('now', 'localtime'))"""
        )
        sid = cur.lastrowid
        name = f"{config.DEFAULT_NAME_PREFIX}{sid:04d}"
        conn.execute("UPDATE students SET name = ? WHERE id = ?", (name, sid))
    return sid, name


def rename_student(student_id: int, new_name: str) -> bool:
    with connect() as conn:
        cur = conn.execute(
            """UPDATE students
               SET name = ?, is_default = 0, updated_at = datetime('now', 'localtime')
               WHERE id = ?""",
            (new_name.strip(), student_id),
        )
        return cur.rowcount > 0


def get_student(student_id: int):
    with connect() as conn:
        return conn.execute(
            "SELECT * FROM students WHERE id = ?", (student_id,)
        ).fetchone()


def list_students() -> list[sqlite3.Row]:
    with connect() as conn:
        return conn.execute(
            """SELECT s.id, s.name, s.is_default, s.created_at,
                      COUNT(f.id) AS samples
               FROM students s LEFT JOIN face_samples f ON f.student_id = s.id
               GROUP BY s.id ORDER BY s.id"""
        ).fetchall()


# ---------- البصمات ----------
def add_sample(student_id: int, embedding: np.ndarray, image_path: str,
               level: str, face_width: int) -> int:
    blob = np.asarray(embedding, dtype=np.float32).tobytes()
    with connect() as conn:
        cur = conn.execute(
            """INSERT INTO face_samples
               (student_id, embedding, image_path, level, face_width, created_at, updated_at)
               VALUES (?, ?, ?, ?, ?, datetime('now', 'localtime'), datetime('now', 'localtime'))""",
            (student_id, blob, image_path, level, face_width),
        )
        return cur.lastrowid


def load_gallery() -> tuple[np.ndarray, np.ndarray]:
    """يعيد (مصفوفة البصمات N×512، مصفوفة معرفات الطلاب N)."""
    with connect() as conn:
        rows = conn.execute(
            "SELECT student_id, embedding FROM face_samples"
        ).fetchall()
    if not rows:
        return np.empty((0, 512), np.float32), np.empty((0,), np.int64)
    embs = np.vstack([np.frombuffer(r["embedding"], dtype=np.float32) for r in rows])
    ids = np.array([r["student_id"] for r in rows], dtype=np.int64)
    return embs, ids


def count_samples_by_level(student_id: int) -> dict[str, int]:
    counts = {lvl: 0 for lvl in config.LEVELS}
    with connect() as conn:
        for r in conn.execute(
            "SELECT level, COUNT(*) c FROM face_samples WHERE student_id = ? GROUP BY level",
            (student_id,),
        ):
            counts[r["level"]] = r["c"]
    return counts


def get_student_samples(student_id: int) -> list[sqlite3.Row]:
    with connect() as conn:
        return conn.execute(
            """SELECT id, image_path, level, face_width, created_at
               FROM face_samples WHERE student_id = ?
               ORDER BY CASE level WHEN 'near' THEN 0 WHEN 'medium' THEN 1 ELSE 2 END, id""",
            (student_id,),
        ).fetchall()


# ---------- الحضور الحي والكاميرات (ربط Laravel) ----------
def get_active_camera_source():
    """يجلب رابط الكاميرا للقاعة التي بها محاضرة جارية حالياً، وإلا يعيد CAMERA_SOURCE الافتراضي."""
    try:
        with connect() as conn:
            row = conn.execute(
                """SELECT c.camera_url
                   FROM lectures l
                   JOIN classrooms c ON l.classroom_id = c.id
                   WHERE l.status = 'running'
                   ORDER BY l.id DESC LIMIT 1"""
            ).fetchone()
            if row and row["camera_url"]:
                cam = str(row["camera_url"]).strip()
                return int(cam) if cam.isdigit() else cam
    except Exception:
        pass
    return config.CAMERA_SOURCE


def record_live_attendance(student_id: int, similarity: float) -> None:
    """يسجل حضور الطالب تلقائياً في المحاضرة المفتوحة حالياً (status = 'running')."""
    with connect() as conn:
        lecture = conn.execute(
            """SELECT id, started_at, grace_period_minutes
               FROM lectures
               WHERE status = 'running'
               ORDER BY id DESC LIMIT 1"""
        ).fetchone()

        if not lecture:
            return

        lecture_id = lecture["id"]
        grace = lecture["grace_period_minutes"] if lecture["grace_period_minutes"] is not None else 15

        att = conn.execute(
            """SELECT id, status, first_seen_at
               FROM attendances
               WHERE lecture_id = ? AND student_id = ?""",
            (lecture_id, student_id),
        ).fetchone()

        if att is None:
            conn.execute(
                """INSERT INTO attendances
                   (lecture_id, student_id, status, first_seen_at, last_seen_at, total_minutes, similarity_score, recorded_by, created_at, updated_at)
                   VALUES (?, ?, 'present', datetime('now', 'localtime'), datetime('now', 'localtime'), 1, ?, 'ai_camera', datetime('now', 'localtime'), datetime('now', 'localtime'))""",
                (lecture_id, student_id, float(similarity)),
            )
        else:
            if att["status"] == "absent":
                is_late = False
                if lecture["started_at"]:
                    row_late = conn.execute(
                        """SELECT (strftime('%s', datetime('now', 'localtime')) - strftime('%s', ?)) / 60.0 > ? AS late""",
                        (lecture["started_at"], grace),
                    ).fetchone()
                    is_late = bool(row_late and row_late["late"])

                new_status = "late" if is_late else "present"

                conn.execute(
                    """UPDATE attendances
                       SET status = ?,
                           first_seen_at = datetime('now', 'localtime'),
                           last_seen_at = datetime('now', 'localtime'),
                           total_minutes = 1,
                           similarity_score = ?,
                           recorded_by = 'ai_camera',
                           updated_at = datetime('now', 'localtime')
                       WHERE id = ?""",
                    (new_status, float(similarity), att["id"]),
                )
            else:
                conn.execute(
                    """UPDATE attendances
                       SET last_seen_at = datetime('now', 'localtime'),
                           total_minutes = MAX(1, CAST((strftime('%s', datetime('now', 'localtime')) - strftime('%s', COALESCE(first_seen_at, datetime('now', 'localtime')))) / 60 AS INTEGER)),
                           similarity_score = MAX(COALESCE(similarity_score, 0), ?),
                           updated_at = datetime('now', 'localtime')
                       WHERE id = ?""",
                    (float(similarity), att["id"]),
                )
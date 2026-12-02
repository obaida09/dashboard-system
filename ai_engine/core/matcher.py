"""
وحدة المطابقة وإدارة معرض البصمات (Gallery & 1-to-1 Matching).
تطبّق عتبات تكيفية حسب المسافة، وغرامة عتبة للوجوه المقطوعة/الجانبية، وهامش تفوق لمنع الخلط.
"""
import numpy as np

import db_queries as db
from core.config import (
    MATCH_THRESHOLD_FAR,
    MATCH_THRESHOLD_MEDIUM,
    MATCH_THRESHOLD_NEAR,
    MIN_TIE_MARGIN,
    PARTIAL_FACE_PENALTY,
    TIE_MARGIN_MAX_SIM,
)
from core.state import log_error


def empty_gallery() -> dict:
    """إنشاء بنية معرض فارغة وسليمة للبدء بها عند تعذر القراءة الأولية من القاعدة."""
    return {
        "embs": np.empty((0, 512), dtype=np.float32),
        "ids": np.empty((0,), dtype=np.int64),
        "unique_ids": np.empty((0,), dtype=np.int64),
        "start_indices": np.empty((0,), dtype=np.int64),
        "centroid_embs": np.empty((0, 512), dtype=np.float32),
        "centroid_ids": np.empty((0,), dtype=np.int64),
        "student_names": {},
        "stage_student_ids": set(),
        "sample_counts": {},
        "running_lecture_id": None,
    }


def safe_load_gallery() -> dict | None:
    """قراءة معرض البصمات من قاعدة البيانات بأمان مع الحماية ضد قفل SQLite."""
    try:
        data = db.load_smart_gallery()
        if not isinstance(data, dict) or "embs" not in data or "unique_ids" not in data:
            raise ValueError("Invalid gallery structure")
        return data
    except Exception as e:
        log_error("safe_load_gallery", e)
        return None


def threshold_for_level(level: str) -> float:
    """إرجاع عتبة التطابق الأساسية حسب مستوى المسافة (near / medium / far)."""
    if level == "near":
        return MATCH_THRESHOLD_NEAR
    if level == "medium":
        return MATCH_THRESHOLD_MEDIUM
    return MATCH_THRESHOLD_FAR


def is_partial_or_extreme_side(det: np.ndarray | None, frame_w: int, frame_h: int) -> bool:
    """
    يكشف إذا كان الوجه مقطوعاً عند حافة الكاميرا أو جانبياً بشدة (إحدى العينين شبه مخفية).
    يُستخدم لرفع عتبة القبول لهذا الوجه فقط دون التأثير على الوجوه البعيدة الكاملة.
    """
    if det is None or len(det) < 14:
        return False

    x, y, bw, bh = float(det[0]), float(det[1]), float(det[2]), float(det[3])

    # 1. الوجه مقطوع عند إحدى حواف الإطار
    if x < 4 or y < 4 or (x + bw) > (frame_w - 4) or (y + bh) > (frame_h - 4):
        return True

    # 2. التفات جانبي حاد جداً (العينان متقاربتان بشدة أو الأنف خرج عن المسافة بين العينين)
    pts = det[4:14].reshape(5, 2)
    r_eye, l_eye, nose = pts[0], pts[1], pts[2]
    eye_dx = float(l_eye[0] - r_eye[0])
    if eye_dx < (bw * 0.14):
        return True
    if (nose[0] <= r_eye[0]) or (nose[0] >= l_eye[0]):
        return True

    return False


def compute_student_scores(
    emb: np.ndarray,
    gallery_data: dict,
) -> tuple[dict[int, float], dict[int, float], float, float]:
    """
    حساب درجة تطابق متجه وجه (512-D) مقابل كل الطلاب في المعرض بضرب مصفوفي واحد:
    (85% لأقرب عينة فردية + 15% لمتوسط بصمات الطالب).
    """
    embs = gallery_data["embs"]
    unique_ids = gallery_data["unique_ids"]
    start_indices = gallery_data["start_indices"]
    c_embs = gallery_data["centroid_embs"]

    if len(unique_ids) == 0 or embs.size == 0:
        return {}, {}, 0.0, 0.0

    sample_sims = embs @ emb
    max_per_student = np.maximum.reduceat(sample_sims, start_indices)
    centroid_sims = c_embs @ emb
    combined = (0.85 * max_per_student) + (0.15 * centroid_sims)

    if len(combined) >= 2:
        top2 = np.sort(combined[np.argpartition(combined, -2)[-2:]])
        second_raw, top_raw = float(top2[0]), float(top2[1])
    else:
        top_raw, second_raw = float(combined[0]), 0.0

    scores: dict[int, float] = {}
    max_sims: dict[int, float] = {}
    mask = combined >= (MATCH_THRESHOLD_FAR - 0.05)
    for sid_val, sc_val, mx_val in zip(unique_ids[mask], combined[mask], max_per_student[mask]):
        sid_int = int(sid_val)
        scores[sid_int] = float(sc_val)
        max_sims[sid_int] = float(mx_val)

    return scores, max_sims, top_raw, second_raw


def assign_faces_one_to_one(
    face_items: list[dict],
    has_multiple_students: bool,
    frame_w: int,
    frame_h: int,
) -> dict[int, tuple[int, float]]:
    """
    تخصيص حصري للهويات (1-to-1) على مستوى اللقطة الكاملة مع:
    - غرامة عتبة (+PARTIAL_FACE_PENALTY) للوجوه الجانبية الحادة أو المقطوعة عند الحافة.
    - اشتراط هامش تفوق (MIN_TIE_MARGIN) للمطابقات الأقل من TIE_MARGIN_MAX_SIM.
    """
    candidate_pairs: list[tuple[float, int, int]] = []

    for idx, item in enumerate(face_items):
        thresh = threshold_for_level(item["level"])
        if is_partial_or_extreme_side(item.get("det"), frame_w, frame_h):
            thresh += PARTIAL_FACE_PENALTY

        top_raw = item["top_raw"]
        second_raw = item["second_raw"]

        for sid, sim in item["scores_map"].items():
            if sim < thresh:
                continue
            if has_multiple_students and sim < TIE_MARGIN_MAX_SIM and (top_raw - second_raw) < MIN_TIE_MARGIN:
                continue
            candidate_pairs.append((sim, idx, sid))

    candidate_pairs.sort(key=lambda pair: pair[0], reverse=True)

    assigned_indices: set[int] = set()
    assigned_sids: set[int] = set()
    assignments: dict[int, tuple[int, float]] = {}

    for sim, idx, sid in candidate_pairs:
        if idx not in assigned_indices and sid not in assigned_sids:
            assigned_indices.add(idx)
            assigned_sids.add(sid)
            assignments[idx] = (sid, sim)

    return assignments
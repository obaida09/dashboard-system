"""
وحدة المتتبعات الزمنية (Trackers):
1. PendingCandidateTracker: يؤكد ظهور الوجه الجديد في لقطتين متتاليتين قبل إنشاء بروفايل له.
2. PresenceTracker: يحسب دقائق التواجد التراكمية لكل طالب داخل المحاضرة الجارية.
3. MatchConfirmationTracker: يؤكد المطابقات الضعيفة (تحت 58%) عبر لقطتين قبل تسجيل الحضور.
"""
import numpy as np

import db_queries as db
from core.config import (
    DIRECT_MATCH_CONFIDENCE,
    PRESENCE_MAX_GAP_SEC,
    WEAK_MATCH_SCANS_TO_CONFIRM,
    WEAK_MATCH_WINDOW_SCANS,
)


class PendingCandidateTracker:
    """ذاكرة مؤقتة للوجوه غير المسجلة تمنع إنشاء بروفايلات عشوائية من لقطة عابرة واحدة."""

    def __init__(self, max_age_scans: int = 3, match_threshold: float = 0.50):
        self.max_age_scans = max_age_scans
        self.match_threshold = match_threshold
        self.candidates: list[dict] = []

    def observe(self, emb: np.ndarray, scan_idx: int) -> int:
        self.candidates = [c for c in self.candidates if (scan_idx - c["last_scan"]) <= self.max_age_scans]
        best, best_sim = None, self.match_threshold

        for cand in self.candidates:
            sim = float(np.dot(cand["emb"], emb))
            if sim > best_sim:
                best_sim, best = sim, cand

        if best is not None:
            mixed = 0.5 * best["emb"] + 0.5 * emb
            norm = float(np.linalg.norm(mixed))
            if norm > 1e-8:
                best["emb"] = (mixed / norm).astype(np.float32)
            best["streak"] += 1
            best["last_scan"] = scan_idx
            return best["streak"]

        self.candidates.append({"emb": emb.copy(), "streak": 1, "last_scan": scan_idx})
        return 1

    def remove_matching(self, emb: np.ndarray) -> None:
        self.candidates = [
            c for c in self.candidates if float(np.dot(c["emb"], emb)) < self.match_threshold
        ]


class PresenceTracker:
    """متتبع مدة حضور كل طالب بالدقائق طوال المحاضرة الجارية مع تجاهل فترات الغياب الطويلة."""

    def __init__(self):
        self.current_lecture_id: int | None = None
        self._records: dict[int, list[float]] = {}

    def sync_lecture(self, lecture_id: int | None) -> None:
        if lecture_id != self.current_lecture_id:
            self.current_lecture_id = lecture_id
            self._records.clear()

    def touch(self, student_id: int, now: float) -> int:
        if self.current_lecture_id is None:
            return 1
        rec = self._records.get(student_id)
        if rec is None:
            existing_mins = db.get_student_attendance_minutes(self.current_lecture_id, student_id)
            self._records[student_id] = [float(existing_mins * 60), now]
            return max(1, existing_mins)

        acc_sec, last_ts = rec
        delta = now - last_ts
        if 0 < delta <= PRESENCE_MAX_GAP_SEC:
            acc_sec += delta
        rec[0], rec[1] = acc_sec, now
        return max(1, int(round(acc_sec / 60.0)))


class MatchConfirmationTracker:
    """
    يؤكد المطابقات الضعيفة/المتوسطة (تحت DIRECT_MATCH_CONFIDENCE) عبر لقطتين
    خلال نافذة زمنية قصيرة قبل تسجيل الحضور، بينما يقبل المطابقات القوية فوراً.
    """

    def __init__(
        self,
        direct_conf: float = DIRECT_MATCH_CONFIDENCE,
        required_hits: int = WEAK_MATCH_SCANS_TO_CONFIRM,
        window_scans: int = WEAK_MATCH_WINDOW_SCANS,
    ):
        self.direct_conf = direct_conf
        self.required_hits = required_hits
        self.window_scans = window_scans
        self.current_lecture_id: int | None = None
        self._hits: dict[int, list[int]] = {}

    def sync_lecture(self, lecture_id: int | None) -> None:
        if lecture_id != self.current_lecture_id:
            self.current_lecture_id = lecture_id
            self._hits.clear()

    def observe(self, student_id: int, sim: float, scan_idx: int) -> tuple[bool, int]:
        history = [s for s in self._hits.get(student_id, []) if (scan_idx - s) <= self.window_scans]
        if not history or history[-1] != scan_idx:
            history.append(scan_idx)
        self._hits[student_id] = history

        if sim >= self.direct_conf:
            return True, max(len(history), self.required_hits)

        return len(history) >= self.required_hits, len(history)
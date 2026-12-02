"""
وحدة إدارة الحالة المشتركة وسجل الأحداث والأخطاء (Thread-Safe).
توفّر قناة آمنة لتبادل الإحصائيات وحالة اتصال الكاميرا بين حلقة المسح وخادم الويب.
"""
import sys
import time
import logging
import traceback
import threading
from collections import deque
from logging.handlers import RotatingFileHandler

import db_queries as db
from core.config import ERROR_LOG_FILE

# تهيئة سجل الأخطاء الدوّار (5 ميجابايت كحد أقصى للملف و 3 نسخ احتياطية)
_file_logger = logging.getLogger("ai_engine_errors")
_file_logger.setLevel(logging.ERROR)
if not _file_logger.handlers:
    _handler = RotatingFileHandler(
        str(ERROR_LOG_FILE),
        maxBytes=5 * 1024 * 1024,
        backupCount=3,
        encoding="utf-8",
    )
    _handler.setFormatter(logging.Formatter("%(message)s"))
    _file_logger.addHandler(_handler)

_RECENT_ERRORS = deque(maxlen=30)
_RECENT_EVENTS = deque(maxlen=50)
_LAST_SCREEN_ERROR = {"text": "", "time": 0.0}
_LOG_LOCK = threading.Lock()
_STATE_LOCK = threading.Lock()

# القاموس المركزي لحالة المحرك والكاميرا (يُقرأ عبر /diagnostics.json)
_ENGINE_STATE = {
    "scan_ms": 0,
    "scan_count": 0,
    "last_scan_time": "-",
    "faces_detected": 0,
    "faces_matched": 0,
    "samples_loaded": 0,
    "students_loaded": 0,
    "lecture_running": False,
    "camera_source": "",
    "resolution": "",
    "gallery_ok": False,
    # حقول مراقبة انقطاع البث لصالح تنبيهات Laravel
    "camera_online": False,
    "camera_error": "",
    "camera_down_since": None,
    "camera_down_sec": 0,
    "last_frame_ok_ts": 0.0,
    "consecutive_failures": 0,
    "started_at_ts": time.time(),
}


def _safe_print(text: str, is_err: bool = False) -> None:
    """طباعة آمنة للطرفية تتجاهل أخطاء الترميز على ويندوز."""
    try:
        print(text, file=(sys.stderr if is_err else sys.stdout), flush=True)
    except Exception:
        pass


def log_event(msg: str) -> None:
    """
    تسجيل حدث تشغيلي عادي (مثل اكتمال مسحة أو تسجيل طالب) مع توقيت بغداد،
    وطباعته في الطرفية وإضافته لقائمة الأحداث الحديثة بواجهة التشخيص.
    """
    entry = f"[{db.app_now().strftime('%H:%M:%S')}] {msg}"
    _safe_print(entry, is_err=False)
    with _LOG_LOCK:
        _RECENT_EVENTS.appendleft(entry)


def log_error(context: str, exc: Exception) -> None:
    """
    تسجيل خطأ برمجي مع كامل تتبع المكدس (Traceback) في:
    1) الطرفية، 2) الذاكرة لواجهة التشخيص، 3) ملف ai_errors.log، 4) شريط التنبيه على الصورة.
    """
    ts = db.app_now().strftime("%Y-%m-%d %H:%M:%S")
    tb_str = traceback.format_exc()
    short_err = f"{context}: {type(exc).__name__}: {exc}"
    full_entry = f"\n{'=' * 70}\n[{ts}] ERROR in {context}\n{tb_str}{'=' * 70}\n"

    _safe_print(full_entry, is_err=True)
    with _LOG_LOCK:
        _RECENT_ERRORS.appendleft(f"[{ts}] {short_err}\n{tb_str.strip()}")
        _LAST_SCREEN_ERROR["text"] = short_err[:110]
        _LAST_SCREEN_ERROR["time"] = time.time()
    try:
        _file_logger.error(full_entry)
    except Exception:
        pass


def get_recent_logs() -> tuple[list[str], list[str]]:
    """إرجاع نسخة آمنة من قائمتي (الأخطاء الحديثة، الأحداث الحديثة) لخادم التشخيص."""
    with _LOG_LOCK:
        return list(_RECENT_ERRORS), list(_RECENT_EVENTS)


def get_active_screen_error(max_age_sec: float = 10.0) -> str:
    """إرجاع نص آخر خطأ برمجي إذا لم يمضِ عليه أكثر من max_age_sec ثانية، وإلا نص فارغ."""
    with _LOG_LOCK:
        err_txt = _LAST_SCREEN_ERROR["text"]
        err_age = time.time() - _LAST_SCREEN_ERROR["time"]
    return err_txt if (err_txt and err_age < max_age_sec) else ""


def update_engine_state(**kwargs) -> None:
    """تحديث حقل أو أكثر في حالة المحرك المشتركة بأمان ضد تداخل الخيوط."""
    with _STATE_LOCK:
        _ENGINE_STATE.update(kwargs)


def snapshot_engine_state() -> dict:
    """أخذ نسخة لحظية كاملة من قاموس حالة المحرك لعرضها في /diagnostics.json."""
    with _STATE_LOCK:
        return dict(_ENGINE_STATE)
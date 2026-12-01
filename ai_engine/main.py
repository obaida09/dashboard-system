"""
النسخة النظيفة والمستقرة لمحرك مسح القاعة الكاملة باللقطات عالية الدقة (/photo.jpg).
القواعد الأساسية:
1. لا توجد أي فلاتر حدة أو زاوية تمنع المطابقة (أي وجه مكتشف يُطابَق فوراً حتى من 7 أمتار).
2. إنشاء بروفايل الطالب وصورته تلقائياً من العينات الملتقطة + بناء مجموعة عينات متنوعة (حتى 8 عينات/طالب).
3. حفظ الصور مباشرة في public/faces/{student_id}/images وتوافق تام مع لوحة Laravel والمنفذ 8765.
"""
import os
import sys
import time
import json
import uuid
import urllib.request
import urllib.parse
import logging
import traceback
import threading
from logging.handlers import RotatingFileHandler
from collections import deque
from pathlib import Path
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer

os.environ["PYTHONIOENCODING"] = "utf-8"
try:
    if hasattr(sys.stdout, "reconfigure"):
        sys.stdout.reconfigure(encoding="utf-8", errors="replace")
    if hasattr(sys.stderr, "reconfigure"):
        sys.stderr.reconfigure(encoding="utf-8", errors="replace")
except Exception:
    pass

import cv2
import numpy as np

import settings as config
import db_queries as db
from face_engine import (
    FaceEngine,
    get_distance_level,
    is_good_for_enrollment,
    crop_face_with_margin,
    boxes_overlap,
)

# ==============================================================================
# 0. السجل الدوّار للأخطاء والأحداث
# ==============================================================================
BASE_DIR = Path(getattr(config, "BASE_DIR", Path(__file__).resolve().parent))
FACES_DIR = Path(getattr(config, "FACES_DIR", BASE_DIR.parent / "public" / "faces"))
YUNET_MODEL = Path(getattr(config, "YUNET_MODEL", BASE_DIR / "models" / "face_detection_yunet_2023mar.onnx"))
ARCFACE_MODEL = Path(getattr(config, "ARCFACE_MODEL", BASE_DIR / "models" / "w600k_r50.onnx"))
STREAM_PORT = int(getattr(config, "STREAM_PORT", 8765))

ERROR_LOG_FILE = BASE_DIR / "ai_errors.log"
_file_logger = logging.getLogger("ai_engine_errors")
_file_logger.setLevel(logging.ERROR)
if not _file_logger.handlers:
    _h = RotatingFileHandler(str(ERROR_LOG_FILE), maxBytes=5 * 1024 * 1024, backupCount=3, encoding="utf-8")
    _h.setFormatter(logging.Formatter("%(message)s"))
    _file_logger.addHandler(_h)

_RECENT_ERRORS = deque(maxlen=30)
_RECENT_EVENTS = deque(maxlen=50)
_LAST_SCREEN_ERROR = {"text": "", "time": 0.0}
_LOG_LOCK = threading.Lock()
_STATE_LOCK = threading.Lock()


def _safe_print(text: str, is_err: bool = False) -> None:
    try:
        print(text, file=(sys.stderr if is_err else sys.stdout), flush=True)
    except Exception:
        pass


def log_event(msg: str) -> None:
    entry = f"[{db.app_now().strftime('%H:%M:%S')}] {msg}"
    _safe_print(entry, is_err=False)
    with _LOG_LOCK:
        _RECENT_EVENTS.appendleft(entry)


def log_error(context: str, exc: Exception) -> None:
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


# ==============================================================================
# 1. إعدادات التشغيل النظيفة (مُعرّفة هنا مباشرة لتفادي تضارب settings.py القديم)
# ==============================================================================
SCAN_INTERVAL_SEC = 3.0          # لقطة عالية الدقة كل 3 ثوانٍ
SNAPSHOT_TIMEOUT_SEC = 6.0
DISPLAY_MAX_WIDTH = 1280

# الكشف والمطابقة (مفتوحة للمسافات البعيدة بدون قيود معرقلة)
MIN_FACE_PX = 20                 # يلتقط الوجوه حتى من آخر القاعة
MATCH_THRESHOLD_NEAR = 0.48
MATCH_THRESHOLD_MEDIUM = 0.44
MATCH_THRESHOLD_FAR = 0.40
MIN_TIE_MARGIN = 0.03            # هامش بسيط فقط عند التقارب الشديد تحت 50%

# إنشاء البروفايل التلقائي + بناء مجموعة العينات المتنوعة
ALLOW_AUTO_REGISTER = True
ALLOW_AUTO_REGISTER_IN_STANDBY = False
UNKNOWN_SCANS_TO_REGISTER = 2    # لقطتان متتاليتان (~6 ثوانٍ) لتأكيد الطالب الجديد
ENROLL_MIN_FACE_PX = 45          # أدنى عرض لوجه يُنشأ منه بروفايل جديد
ENROLL_MAX_EXISTING_SIM = 0.38   # إذا كان التشابه أقل من 38% فهو شخص جديد فعلاً

# حفظ عينات إضافية متنوعة لتحسين دقة المطابقة مستقبلاً
ENRICH_MIN_SIM = 0.58            # ثقة كافية أنه نفس الطالب
ENRICH_MAX_DUPLICATE_SIM = 0.90  # لا نحفظ نسخة مطابقة تماماً لنفس الوضعية بعد أول 3 عينات
MAX_SAMPLES_PER_STUDENT = 8      # إجمالي العينات المحفوظة لكل طالب
SAMPLE_COOLDOWN_SEC = 10.0

GALLERY_MAX_STALE_SEC = 30.0
PRESENCE_MAX_GAP_SEC = 180.0
DEFAULT_NAME_PREFIX = "طالب_"
MAX_STREAM_CLIENTS = 6
ALLOWED_CORS_ORIGINS = {
    "http://127.0.0.1:8000",
    "http://localhost:8000",
    "http://127.0.0.1:8765",
    "http://localhost:8765",
}


def _load_arabic_font():
    for path in (
        "C:/Windows/Fonts/arial.ttf",
        "C:/Windows/Fonts/tahoma.ttf",
        "/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf",
        "/usr/share/fonts/truetype/noto/NotoSansArabic-Regular.ttf",
    ):
        if os.path.exists(path):
            return ImageFont.truetype(path, 17)
    return ImageFont.load_default()


try:
    from PIL import Image, ImageDraw, ImageFont

    PIL_AVAILABLE = True
    CACHED_FONT = _load_arabic_font()
except Exception:
    PIL_AVAILABLE = False
    CACHED_FONT = None

try:
    import arabic_reshaper
    from bidi.algorithm import get_display

    ARABIC_SHAPER_AVAILABLE = True
except ImportError:
    ARABIC_SHAPER_AVAILABLE = False

_LABEL_BITMAP_CACHE: dict[tuple[str, tuple[int, int, int]], np.ndarray] = {}

ENGINE_STATE = {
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
    # حقول مراقبة انقطاع البث
    "camera_online": False,
    "camera_error": "",
    "camera_down_since": None,
    "camera_down_sec": 0,
    "last_frame_ok_ts": 0.0,
    "consecutive_failures": 0,
    "started_at_ts": time.time(),
}


def update_engine_state(**kwargs) -> None:
    with _STATE_LOCK:
        ENGINE_STATE.update(kwargs)


def snapshot_engine_state() -> dict:
    with _STATE_LOCK:
        return dict(ENGINE_STATE)


# ==============================================================================
# 2. ملتقط الصور عالية الدقة (/photo.jpg تلقائياً + دعم احتياطي لـ USB/RTSP)
# ==============================================================================
def normalize_snapshot_source(src: int | str) -> int | str:
    if isinstance(src, int):
        return src
    s = str(src).strip()
    if s.isdigit():
        return int(s)
    if s.lower().startswith(("http://", "https://")):
        parsed = urllib.parse.urlsplit(s)
        if parsed.path.lower().rstrip("/") in ("", "/video", "/videofeed", "/mjpeg"):
            return urllib.parse.urlunsplit((parsed.scheme, parsed.netloc, "/photo.jpg", "", ""))
    return s


class HighResSnapshotGrabber:
    def __init__(self, src: int | str):
        self.raw_src = src
        self.src = normalize_snapshot_source(src)
        self.cap = None
        update_engine_state(camera_source=str(self.src))

    def switch_source(self, new_raw_src: int | str) -> None:
        if new_raw_src == self.raw_src:
            return
        self.release()
        self.raw_src = new_raw_src
        self.src = normalize_snapshot_source(new_raw_src)
        update_engine_state(camera_source=str(self.src))
        log_event(f"Switched camera source -> {self.src}")

    def _is_http_image(self) -> bool:
        return isinstance(self.src, str) and self.src.lower().startswith(("http://", "https://"))

    def capture(self) -> tuple[bool, np.ndarray | None, str]:
        if self._is_http_image():
            try:
                sep = "&" if "?" in self.src else "?"
                url = f"{self.src}{sep}t={int(time.time() * 1000)}"
                req = urllib.request.Request(url, headers={"User-Agent": "ClassroomAIScanner/2.0"})
                with urllib.request.urlopen(req, timeout=SNAPSHOT_TIMEOUT_SEC) as resp:
                    raw = resp.read()
                frame = cv2.imdecode(np.frombuffer(raw, dtype=np.uint8), cv2.IMREAD_COLOR)
                if frame is not None and frame.size > 0:
                    return True, frame, ""
                return False, None, "Invalid JPEG frame"
            except Exception as e:
                return False, None, str(e)

        try:
            if self.cap is None or not self.cap.isOpened():
                if isinstance(self.src, int):
                    self.cap = cv2.VideoCapture(self.src, cv2.CAP_DSHOW)
                    if not self.cap.isOpened():
                        self.cap = cv2.VideoCapture(self.src)
                    self.cap.set(cv2.CAP_PROP_FRAME_WIDTH, 1920)
                    self.cap.set(cv2.CAP_PROP_FRAME_HEIGHT, 1080)
                else:
                    os.environ.setdefault("OPENCV_FFMPEG_CAPTURE_OPTIONS", "rtsp_transport;tcp")
                    self.cap = cv2.VideoCapture(self.src, cv2.CAP_FFMPEG)
                    self.cap.set(cv2.CAP_PROP_BUFFERSIZE, 1)

            if not self.cap or not self.cap.isOpened():
                return False, None, "Could not open camera"

            for _ in range(3):
                self.cap.grab()
            ret, frame = self.cap.read()
            if ret and frame is not None and frame.size > 0:
                return True, frame, ""
            self.release()
            return False, None, "Empty frame"
        except Exception as e:
            self.release()
            return False, None, str(e)

    def release(self) -> None:
        if self.cap is not None:
            try:
                self.cap.release()
            except Exception:
                pass
            self.cap = None


# ==============================================================================
# 3. سيرفر العرض والتشخيص على المنفذ 8765
# ==============================================================================
latest_jpeg_frame = None
frame_lock = threading.Lock()
_active_stream_clients = 0
_clients_lock = threading.Lock()


def update_stream_frame(frame: np.ndarray, quality: int = 85) -> None:
    global latest_jpeg_frame
    try:
        with _LOG_LOCK:
            err_txt = _LAST_SCREEN_ERROR["text"]
            err_age = time.time() - _LAST_SCREEN_ERROR["time"]
        if err_txt and err_age < 10.0:
            fh, fw = frame.shape[:2]
            cv2.rectangle(frame, (0, fh - 32), (fw, fh), (0, 0, 180), -1)
            cv2.putText(frame, f"ERR: {err_txt}", (10, fh - 10), cv2.FONT_HERSHEY_SIMPLEX, 0.55, (255, 255, 255), 1)

        ok, buf = cv2.imencode(".jpg", frame, [int(cv2.IMWRITE_JPEG_QUALITY), quality])
        if ok:
            with frame_lock:
                latest_jpeg_frame = buf.tobytes()
    except Exception as e:
        log_error("update_stream_frame", e)


def create_placeholder_frame(message: str) -> np.ndarray:
    img = np.zeros((540, 960, 3), dtype=np.uint8)
    img[:] = (30, 25, 20)
    cv2.putText(img, message, (50, 270), cv2.FONT_HERSHEY_SIMPLEX, 0.8, (255, 255, 255), 2, cv2.LINE_AA)
    return img


class SnapshotHTTPHandler(BaseHTTPRequestHandler):
    def setup(self):
        super().setup()
        self.request.settimeout(8.0)

    def _send_cors_header(self) -> None:
        origin = self.headers.get("Origin")
        if origin and origin in ALLOWED_CORS_ORIGINS:
            self.send_header("Access-Control-Allow-Origin", origin)
            self.send_header("Vary", "Origin")

    def do_GET(self):
        global _active_stream_clients
        path = self.path.split("?")[0]

        if path in ("/", "/index.html"):
            html = """<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <title>ماسح القاعة باللقطات عالية الدقة - AI Engine</title>
    <style>
        body { margin:0; padding:16px; background:#0f172a; color:#f8fafc; font-family:system-ui, sans-serif; }
        .container { max-width:1200px; margin:0 auto; display:grid; gap:14px; }
        .video-box { background:#000; border-radius:14px; overflow:hidden; text-align:center; border:1px solid #334155; }
        .video-box img { max-width:100%; max-height:70vh; display:block; margin:0 auto; }
        .stats-bar { display:flex; flex-wrap:wrap; gap:10px; background:#1e293b; padding:12px 16px; border-radius:12px; font-size:14px; }
        .badge { background:#334155; padding:4px 10px; border-radius:8px; font-weight:bold; }
        .panels { display:grid; grid-template-columns:1fr 1fr; gap:14px; }
        .panel { background:#1e293b; border:1px solid #334155; border-radius:12px; padding:12px; }
        .panel h3 { margin:0 0 8px 0; font-size:15px; }
        pre { margin:0; font-family:Consolas, monospace; font-size:12px; direction:ltr; text-align:left;
              background:#090d16; padding:10px; border-radius:8px; height:210px; overflow-y:auto; white-space:pre-wrap; }
        .err-pre { color:#fca5a5; border:1px solid #7f1d1d; }
        .evt-pre { color:#86efac; border:1px solid #14532d; }
    </style>
</head>
<body>
<div class="container">
    <div class="stats-bar">
        <div class="badge">الدقة الفعلية: <span id="st-res">-</span></div>
        <div class="badge">زمن المسح: <span id="st-ms">0</span> ms</div>
        <div class="badge">الوجوه: <span id="st-det">0</span> | المطابقون: <span id="st-mat">0</span></div>
        <div class="badge">آخر لقطة: <span id="st-time">-</span></div>
        <div class="badge">الطلاب: <span id="st-stu">0</span> | العينات: <span id="st-smp">0</span></div>
        <div class="badge">القاعدة: <span id="st-db">-</span></div>
        <div class="badge">المحاضرة: <span id="st-lec">-</span></div>
    </div>
    <div class="video-box"><img id="snap-img" src="/frame.jpg" alt="Latest Scan" /></div>
    <div class="panels">
        <div class="panel">
            <h3 style="color:#f87171;">⚠️ سجل الأخطاء</h3>
            <pre id="err-box" class="err-pre">لا توجد أخطاء ✓</pre>
        </div>
        <div class="panel">
            <h3 style="color:#4ade80;">📋 سجل المسح والتعرف</h3>
            <pre id="evt-box" class="evt-pre">جاري الاتصال...</pre>
        </div>
    </div>
</div>
<script>
let lastScan = -1;
setInterval(async () => {
    try {
        const r = await fetch('/diagnostics.json?t=' + Date.now());
        const d = await r.json();
        document.getElementById('st-res').textContent = d.state.resolution || '-';
        document.getElementById('st-ms').textContent = d.state.scan_ms;
        document.getElementById('st-det').textContent = d.state.faces_detected;
        document.getElementById('st-mat').textContent = d.state.faces_matched;
        document.getElementById('st-time').textContent = d.state.last_scan_time;
        document.getElementById('st-stu').textContent = d.state.students_loaded;
        document.getElementById('st-smp').textContent = d.state.samples_loaded;
        document.getElementById('st-db').textContent = d.state.gallery_ok ? 'متزامنة ✓' : 'مقفلة';
        document.getElementById('st-lec').textContent = d.state.lecture_running ? 'جارية (Running)' : 'معاينة (Standby)';
        document.getElementById('err-box').textContent = d.errors.length ? d.errors.join('\\n\\n') : 'لا توجد أخطاء ✓';
        document.getElementById('evt-box').textContent = d.events.length ? d.events.join('\\n') : 'بانتظار أول لقطة...';
        if (d.state.scan_count !== lastScan) {
            lastScan = d.state.scan_count;
            document.getElementById('snap-img').src = '/frame.jpg?t=' + Date.now();
        }
    } catch (e) {}
}, 1000);
</script>
</body>
</html>""".encode("utf-8")
            self.send_response(200)
            self.send_header("Content-Type", "text/html; charset=utf-8")
            self.send_header("Content-Length", str(len(html)))
            self.end_headers()
            self.wfile.write(html)

        elif path == "/diagnostics.json":
            state_snap = snapshot_engine_state()
            now_ts = time.time()
            down_since = state_snap.get("camera_down_since")
            last_ok = float(state_snap.get("last_frame_ok_ts") or 0.0)
            started_at = float(state_snap.get("started_at_ts") or now_ts)

            state_snap["camera_down_sec"] = int(now_ts - down_since) if down_since else 0
            state_snap["seconds_since_last_frame"] = (
                int(now_ts - last_ok) if last_ok > 0 else int(now_ts - started_at)
            )
            state_snap["server_ts"] = int(now_ts)

            with _LOG_LOCK:
                payload = json.dumps(
                    {
                        "state": state_snap,
                        "errors": list(_RECENT_ERRORS),
                        "events": list(_RECENT_EVENTS),
                    },
                    ensure_ascii=False,
                ).encode("utf-8")
            self.send_response(200)
            self.send_header("Content-Type", "application/json; charset=utf-8")
            self.send_header("Cache-Control", "no-store")
            self._send_cors_header()
            self.end_headers()
            self.wfile.write(payload)

        elif path == "/frame.jpg":
            with frame_lock:
                jpg = latest_jpeg_frame
            if jpg is None:
                self.send_response(503)
                self.end_headers()
                return
            self.send_response(200)
            self.send_header("Content-Type", "image/jpeg")
            self.send_header("Content-Length", str(len(jpg)))
            self.send_header("Cache-Control", "no-store, no-cache, must-revalidate, max-age=0")
            self._send_cors_header()
            self.end_headers()
            try:
                self.wfile.write(jpg)
                self.wfile.flush()
            except Exception:
                pass

        elif path == "/stream.mjpg":
            with _clients_lock:
                if _active_stream_clients >= MAX_STREAM_CLIENTS:
                    self.send_response(503)
                    self.end_headers()
                    return
                _active_stream_clients += 1
            try:
                self.send_response(200)
                self.send_header("Cache-Control", "no-cache, no-store, must-revalidate")
                self._send_cors_header()
                self.send_header("Content-Type", "multipart/x-mixed-replace; boundary=FRAME")
                self.end_headers()
                while True:
                    with frame_lock:
                        jpg = latest_jpeg_frame
                    if jpg is not None:
                        hdr = f"--FRAME\r\nContent-Type: image/jpeg\r\nContent-Length: {len(jpg)}\r\n\r\n".encode("utf-8")
                        self.wfile.write(hdr)
                        self.wfile.write(jpg)
                        self.wfile.write(b"\r\n")
                        self.wfile.flush()
                    time.sleep(0.8)
            except (BrokenPipeError, ConnectionResetError, ConnectionAbortedError, ConnectionError, TimeoutError, OSError):
                pass
            finally:
                with _clients_lock:
                    _active_stream_clients = max(0, _active_stream_clients - 1)
        else:
            self.send_response(404)
            self.end_headers()

    def log_message(self, format, *args):
        return


def start_stream_server(port: int = STREAM_PORT) -> None:
    update_stream_frame(create_placeholder_frame("Starting Classroom Snapshot Scanner..."))
    server = ThreadingHTTPServer(("127.0.0.1", port), SnapshotHTTPHandler)
    threading.Thread(target=server.serve_forever, daemon=True).start()
    log_event(f"Server ready at http://127.0.0.1:{port}/")


# ==============================================================================
# 4. المطابقة السريعة (أفضل عينة لكل طالب + هامش أمان خفيف)
# ==============================================================================
def compute_student_scores(emb: np.ndarray, gallery_data: dict) -> tuple[dict[int, float], dict[int, float], float, float]:
    """
    يُرجع:
    - scores: الدرجة المدمجة لكل طالب (0.85 لأفضل عينة + 0.15 للمتوسط)
    - max_sims: أعلى تطابق مباشر مع عينات الطالب (لمنع حفظ عينات مكررة)
    - top_raw, second_raw: أعلى درجتين للمقارنة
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


def threshold_for_level(level: str) -> float:
    if level == "near":
        return MATCH_THRESHOLD_NEAR
    if level == "medium":
        return MATCH_THRESHOLD_MEDIUM
    return MATCH_THRESHOLD_FAR


def _get_label_badge(text: str, color: tuple[int, int, int]) -> np.ndarray:
    key = (text, color)
    if key in _LABEL_BITMAP_CACHE:
        return _LABEL_BITMAP_CACHE[key]
    if len(_LABEL_BITMAP_CACHE) > 400:
        _LABEL_BITMAP_CACHE.clear()

    if PIL_AVAILABLE and CACHED_FONT is not None:
        try:
            disp = get_display(arabic_reshaper.reshape(text)) if ARABIC_SHAPER_AVAILABLE else text
            bbox = ImageDraw.Draw(Image.new("RGB", (1, 1))).textbbox((0, 0), disp, font=CACHED_FONT)
            tw = max(24, int(bbox[2] - bbox[0] + 14))
            th = max(22, int(bbox[3] - bbox[1] + 8))
            pil = Image.new("RGB", (tw, th), (color[2], color[1], color[0]))
            ImageDraw.Draw(pil).text((7 - bbox[0], 4 - bbox[1]), disp, font=CACHED_FONT, fill=(255, 255, 255))
            bgr = cv2.cvtColor(np.array(pil), cv2.COLOR_RGB2BGR)
            _LABEL_BITMAP_CACHE[key] = bgr
            return bgr
        except Exception:
            pass

    bgr = np.full((24, 200, 3), color, dtype=np.uint8)
    cv2.putText(bgr, text, (5, 17), cv2.FONT_HERSHEY_SIMPLEX, 0.5, (255, 255, 255), 1)
    _LABEL_BITMAP_CACHE[key] = bgr
    return bgr


def draw_label(frame: np.ndarray, text: str, pos: tuple[int, int], color: tuple[int, int, int]) -> np.ndarray:
    fh, fw = frame.shape[:2]
    badge = _get_label_badge(text, color)
    bh, bw = min(badge.shape[0], fh), min(badge.shape[1], fw)
    x1 = max(0, min(int(pos[0]), fw - bw))
    y1 = max(0, min(int(pos[1]), fh - bh))
    frame[y1 : y1 + bh, x1 : x1 + bw] = badge[:bh, :bw]
    return frame


# ==============================================================================
# 5. ذاكرة المرشحين الجدد + عدّاد مدة التواجد + تحميل المعرض الآمن
# ==============================================================================
class PendingCandidateTracker:
    def __init__(self, max_age_scans: int = 3):
        self.max_age_scans = max_age_scans
        self.candidates: list[dict] = []

    def observe(self, emb: np.ndarray, scan_idx: int) -> int:
        self.candidates = [c for c in self.candidates if (scan_idx - c["last_scan"]) <= self.max_age_scans]
        best, best_sim = None, 0.50
        for c in self.candidates:
            sim = float(np.dot(c["emb"], emb))
            if sim > best_sim:
                best_sim, best = sim, c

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
        self.candidates = [c for c in self.candidates if float(np.dot(c["emb"], emb)) < 0.50]


class PresenceTracker:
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


def _empty_gallery() -> dict:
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
    try:
        data = db.load_smart_gallery()
        if not isinstance(data, dict) or "embs" not in data or "unique_ids" not in data:
            raise ValueError("Invalid gallery structure")
        return data
    except Exception as e:
        log_error("safe_load_gallery", e)
        return None


# ==============================================================================
# 6. الحلقة الرئيسية لمسح القاعة
# ==============================================================================
def main():
    FACES_DIR.mkdir(parents=True, exist_ok=True)
    db.init_database()

    db.cleanup_empty_default_students()
    db.cleanup_orphaned_samples()
    db.clean_polluted_samples_medoid(min_self_sim=0.40)

    start_stream_server(port=STREAM_PORT)

    try:
        engine = FaceEngine(YUNET_MODEL, ARCFACE_MODEL)
    except Exception as e:
        log_error("FaceEngine Init", e)
        update_stream_frame(create_placeholder_frame(f"Model Init Failed: {e}"))
        time.sleep(10)
        return

    grabber = HighResSnapshotGrabber(db.get_active_camera_source())
    presence_tracker = PresenceTracker()
    pending_tracker = PendingCandidateTracker()
    last_enrich_time: dict[int, float] = {}

    gallery_data = _empty_gallery()
    gallery_ok = False
    gallery_last_ok_time = 0.0
    last_gallery_ver = ()

    init_gal = safe_load_gallery()
    if init_gal is not None:
        gallery_data = init_gal
        gallery_ok = True
        gallery_last_ok_time = time.time()
        last_gallery_ver = db.get_gallery_version()
        presence_tracker.sync_lecture(gallery_data["running_lecture_id"])

    update_engine_state(
        samples_loaded=len(gallery_data["ids"]),
        students_loaded=len(gallery_data["student_names"]),
        lecture_running=gallery_data["running_lecture_id"] is not None,
        gallery_ok=gallery_ok,
    )

    log_event(
        f"Ready | Source={grabber.src} | Thresh(N/M/F)={int(MATCH_THRESHOLD_NEAR*100)}%/{int(MATCH_THRESHOLD_MEDIUM*100)}%/{int(MATCH_THRESHOLD_FAR*100)}% | "
        f"Students={len(gallery_data['student_names'])}, Samples={len(gallery_data['ids'])}"
    )

    scan_count = 0
    consecutive_failures = 0
    camera_down_since: float | None = None
    ever_connected = False
    try:
        while True:
            cycle_start = time.time()
            try:
                active_src = db.get_active_camera_source()
                if active_src != grabber.raw_src:
                    grabber.switch_source(active_src)

                # مزامنة آمنة للمعرض قبل كل مسحة
                new_ver = db.get_gallery_version()
                if new_ver == ():
                    gallery_ok = False
                    update_engine_state(gallery_ok=False)
                elif (not gallery_ok) or (new_ver != last_gallery_ver):
                    loaded = safe_load_gallery()
                    if loaded is not None:
                        gallery_data = loaded
                        gallery_ok = True
                        gallery_last_ok_time = time.time()
                        last_gallery_ver = new_ver
                        presence_tracker.sync_lecture(gallery_data["running_lecture_id"])
                        update_engine_state(
                            samples_loaded=len(gallery_data["ids"]),
                            students_loaded=len(gallery_data["student_names"]),
                            lecture_running=gallery_data["running_lecture_id"] is not None,
                            gallery_ok=True,
                        )
                    else:
                        gallery_ok = False
                        update_engine_state(gallery_ok=False)
                else:
                    gallery_last_ok_time = time.time()
                    update_engine_state(gallery_ok=True)

                # التقاط صورة كاملة الدقة ومراقبة الانقطاع
                ok, frame, err_msg = grabber.capture()
                if not ok or frame is None:
                    consecutive_failures += 1
                    if camera_down_since is None:
                        camera_down_since = time.time()

                    # تجنّب التنبيه الكاذب لخطأ لحظي واحد إذا كانت الكاميرا متصلة سابقاً
                    still_online = (
                        ever_connected
                        and consecutive_failures < 2
                        and (time.time() - camera_down_since) < 10.0
                    )
                    update_engine_state(
                        camera_online=still_online,
                        camera_error=err_msg or "تعذر استلام صورة من الكاميرا",
                        camera_down_since=camera_down_since,
                        consecutive_failures=consecutive_failures,
                        lecture_running=gallery_data["running_lecture_id"] is not None,
                    )
                    log_event(f"Camera offline (#{consecutive_failures}): {err_msg}")
                    update_stream_frame(create_placeholder_frame(f"Camera Offline! ({str(err_msg)[:45]})"))
                    time.sleep(2.0)
                    continue

                # تمت استعادة/نجاح الالتقاط
                if camera_down_since is not None:
                    log_event(f"Camera stream restored after {int(time.time() - camera_down_since)}s.")
                ever_connected = True
                consecutive_failures = 0
                camera_down_since = None
                update_engine_state(
                    camera_online=True,
                    camera_error="",
                    camera_down_since=None,
                    camera_down_sec=0,
                    last_frame_ok_ts=time.time(),
                    consecutive_failures=0,
                )
                if not ok or frame is None:
                    log_event(f"Camera waiting: {err_msg}")
                    update_stream_frame(create_placeholder_frame(f"Waiting for camera... ({err_msg[:50]})"))
                    time.sleep(2.0)
                    continue

                scan_count += 1
                now = time.time()
                h, w = frame.shape[:2]
                gallery_fresh = gallery_ok and ((now - gallery_last_ok_time) <= GALLERY_MAX_STALE_SEC)
                lecture_running = gallery_data["running_lecture_id"] is not None
                can_auto_register = (
                    ALLOW_AUTO_REGISTER
                    and gallery_fresh
                    and (lecture_running or ALLOW_AUTO_REGISTER_IN_STANDBY)
                )

                # 1. كشف كل الوجوه في الصورة عالية الدقة (قريب وبعيد)
                raw_dets = engine.detect_high_res(frame)
                valid_dets = []
                all_boxes: list[tuple[int, int, int, int]] = []
                for det in raw_dets:
                    x, y, bw, bh = int(det[0]), int(det[1]), int(det[2]), int(det[3])
                    if bw >= MIN_FACE_PX and bh >= MIN_FACE_PX:
                        valid_dets.append((det, (x, y, bw, bh)))
                        all_boxes.append((x, y, bw, bh))

                # 2. استخراج البصمة لكل وجه مكتشف بدون أي فلاتر تمنع المطابقة
                face_items = []
                for det_i, (det, bbox) in enumerate(valid_dets):
                    bw = bbox[2]
                    level = get_distance_level(bw, w)
                    emb = engine.embed(frame, det)
                    if not np.any(emb):
                        continue
                    enroll_ok, enroll_reason = is_good_for_enrollment(frame.shape, det, min_px=ENROLL_MIN_FACE_PX)
                    scores_map, max_sims, top_raw, second_raw = compute_student_scores(emb, gallery_data)
                    face_items.append(
                        (det_i, bbox, emb, level, enroll_ok, enroll_reason, scores_map, max_sims, top_raw, second_raw)
                    )

                # 3. تخصيص الهوية الحصري (1-to-1) على مستوى القاعة كلها
                candidate_pairs = []
                has_multi = len(gallery_data["unique_ids"]) > 1
                for idx, (_, _, _, level, _, _, scores_map, _, top_raw, second_raw) in enumerate(face_items):
                    thresh = threshold_for_level(level)
                    for sid, sim in scores_map.items():
                        if sim < thresh:
                            continue
                        if has_multi and sim < 0.50 and (top_raw - second_raw) < MIN_TIE_MARGIN:
                            continue
                        candidate_pairs.append((sim, idx, sid))

                candidate_pairs.sort(key=lambda it: it[0], reverse=True)
                assigned_indices: set[int] = set()
                assigned_sids: set[int] = set()
                assignments: dict[int, tuple[int, float]] = {}

                for sim, idx, sid in candidate_pairs:
                    if idx not in assigned_indices and sid not in assigned_sids:
                        assigned_indices.add(idx)
                        assigned_sids.add(sid)
                        assignments[idx] = (sid, sim)

                # 4. تحضير صورة العرض (1280px) وتنفيذ الحضور / التعزيز / التسجيل التلقائي
                disp_scale = min(1.0, DISPLAY_MAX_WIDTH / float(max(1, w)))
                vis_frame = (
                    cv2.resize(frame, (int(w * disp_scale), int(h * disp_scale)), interpolation=cv2.INTER_AREA)
                    if disp_scale < 1.0
                    else frame.copy()
                )

                matched_count = 0
                gallery_modified = False

                for idx, (det_i, bbox, emb, level, enroll_ok, enroll_reason, _, max_sims, top_raw, _) in enumerate(face_items):
                    x, y, bw, bh = bbox
                    dx, dy = int(x * disp_scale), int(y * disp_scale)
                    dbw, dbh = max(12, int(bw * disp_scale)), max(12, int(bh * disp_scale))

                    if idx in assignments:
                        sid, sim = assignments[idx]
                        name = gallery_data["student_names"].get(sid, f"{DEFAULT_NAME_PREFIX}{sid:04d}")
                        stage_ids = gallery_data.get("stage_student_ids", set())
                        # في وضع المعاينة بدون محاضرة يُعرض الجميع بشكل طبيعي، وأثناء المحاضرة يُحصر الحضور بطلابها فقط
                        belongs_to_lecture = (not lecture_running) or (sid in stage_ids)

                        if belongs_to_lecture:
                            matched_count += 1
                            color = (34, 197, 94)  # أخضر: طالب تابع للمحاضرة الجارية
                            label = f"{name} ({int(sim * 100)}%) [{bw}px]"

                            if lecture_running:
                                acc_mins = presence_tracker.touch(sid, now)
                                db.record_live_attendance(sid, sim, accumulated_minutes=acc_mins)

                            # بناء مجموعة عينات متنوعة للطالب (حتى 8 عينات)
                            is_isolated = not any(
                                boxes_overlap(bbox, ob) for j, ob in enumerate(all_boxes) if j != det_i
                            )
                            total_samples = sum(gallery_data["sample_counts"].get(sid, {}).values())
                            best_own_sim = max_sims.get(sid, sim)
                            adds_variety = (total_samples < 3) or (best_own_sim <= ENRICH_MAX_DUPLICATE_SIM)

                            if (
                                gallery_fresh
                                and enroll_ok
                                and is_isolated
                                and sim >= ENRICH_MIN_SIM
                                and total_samples < MAX_SAMPLES_PER_STUDENT
                                and adds_variety
                                and (now - last_enrich_time.get(sid, 0.0)) >= SAMPLE_COOLDOWN_SEC
                            ):
                                crop_bgr = crop_face_with_margin(frame, bbox)
                                folder = str(sid)
                                s_dir = FACES_DIR / folder / "images"
                                s_dir.mkdir(parents=True, exist_ok=True)
                                fname = f"{level}_{uuid.uuid4().hex[:8]}.jpg"
                                if cv2.imwrite(str(s_dir / fname), crop_bgr):
                                    db.add_sample(sid, emb, f"faces/{folder}/images/{fname}", level, bw)
                                    last_enrich_time[sid] = now
                                    gallery_modified = True
                                    log_event(f"Saved sample #{total_samples + 1} ({level}, {bw}px) for {name} (ID={sid})")
                        else:
                            # طالب معروف لكنه من قسم أو مرحلة أخرى: لا يُسجل حضوره ولا يُنشأ له حساب مكرر
                            color = (180, 105, 255)
                            label = f"{name} (قسم/مرحلة أخرى) [{bw}px]"
                        sim_pct = int(top_raw * 100)

                        if not gallery_fresh:
                            label = f"مزامنة القاعدة... [{bw}px]"
                        elif not can_auto_register:
                            label = f"غير مسجل [{sim_pct}% | {bw}px]"
                        elif top_raw >= ENROLL_MAX_EXISTING_SIM:
                            # قريب من طالب موجود -> لا نكرره، ننتظر لقطة أوضح
                            label = f"جاري التحقق [{sim_pct}% | {bw}px]"
                        elif enroll_ok:
                            streak = pending_tracker.observe(emb, scan_count)
                            if streak >= UNKNOWN_SCANS_TO_REGISTER:
                                crop_bgr = crop_face_with_margin(frame, bbox)
                                new_sid, new_name, _ = db.register_student_with_sample(
                                    embedding=emb,
                                    crop_bgr=crop_bgr,
                                    level=level,
                                    face_width=bw,
                                    faces_dir=FACES_DIR,
                                )
                                pending_tracker.remove_matching(emb)
                                gallery_modified = True
                                matched_count += 1
                                color = (34, 197, 94)
                                label = f"{new_name} (جديد ✓) [{bw}px]"

                                if lecture_running:
                                    acc_mins = presence_tracker.touch(new_sid, now)
                                    db.record_live_attendance(new_sid, 1.0, accumulated_minutes=acc_mins)
                                log_event(f"Created profile ({level}, {bw}px): {new_name} (ID={new_sid})")
                            else:
                                color = (0, 165, 255)
                                label = f"طالب جديد ({streak}/{UNKNOWN_SCANS_TO_REGISTER}) [{sim_pct}% | {bw}px]"
                        else:
                            label = f"{enroll_reason} [{sim_pct}% | {bw}px]"

                    cv2.rectangle(vis_frame, (dx, dy), (dx + dbw, dy + dbh), color, 2)
                    vis_frame = draw_label(vis_frame, label, (dx, max(4, dy - 26)), color)

                if gallery_modified:
                    loaded = safe_load_gallery()
                    if loaded is not None:
                        gallery_data = loaded
                        gallery_ok = True
                        gallery_last_ok_time = time.time()
                        last_gallery_ver = db.get_gallery_version()
                    else:
                        gallery_ok = False

                elapsed_ms = int((time.time() - cycle_start) * 1000)
                scan_ts = db.app_now().strftime("%H:%M:%S")

                cv2.rectangle(vis_frame, (0, 0), (vis_frame.shape[1], 34), (15, 23, 42), -1)
                cv2.putText(
                    vis_frame,
                    f"SCAN #{scan_count} | {w}x{h} | {elapsed_ms}ms | Faces: {len(face_items)} | Matched: {matched_count} | {scan_ts}",
                    (12, 23),
                    cv2.FONT_HERSHEY_SIMPLEX,
                    0.58,
                    (56, 189, 248),
                    2,
                    cv2.LINE_AA,
                )

                update_stream_frame(vis_frame)
                update_engine_state(
                    scan_ms=elapsed_ms,
                    scan_count=scan_count,
                    last_scan_time=scan_ts,
                    faces_detected=len(face_items),
                    faces_matched=matched_count,
                    resolution=f"{w}x{h}",
                    samples_loaded=len(gallery_data["ids"]),
                    students_loaded=len(gallery_data["student_names"]),
                    lecture_running=lecture_running,
                    gallery_ok=gallery_ok,
                )
                log_event(f"Scan #{scan_count} ({w}x{h}) {elapsed_ms}ms -> Faces={len(face_items)}, Matched={matched_count}")

            except Exception as loop_err:
                log_error("Scan Loop", loop_err)

            time.sleep(max(0.3, SCAN_INTERVAL_SEC - (time.time() - cycle_start)))

    except KeyboardInterrupt:
        log_event("Stopped by user.")
    finally:
        grabber.release()


if __name__ == "__main__":
    main()
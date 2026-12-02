"""
خادم العرض والتشخيص المحلي (HTTP Server on Port 8765).
يخدم واجهة التشخيص، ولقطة العرض (/frame.jpg)، وتوافق MJPEG (/stream.mjpg)،
ونقطة فحص الحالة (/diagnostics.json) التي يعتمدها Laravel في تنبيهات الانقطاع.
"""
import time
import json
import threading
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer

import cv2
import numpy as np

from core.config import ALLOWED_CORS_ORIGINS, MAX_STREAM_CLIENTS, STREAM_PORT
from core.state import (
    get_active_screen_error,
    get_recent_logs,
    log_error,
    log_event,
    snapshot_engine_state,
)

_latest_jpeg_frame: bytes | None = None
_frame_lock = threading.Lock()
_active_stream_clients = 0
_clients_lock = threading.Lock()

# صفحة HTML الخاصة بواجهة التشخيص على http://127.0.0.1:8765/
_DIAGNOSTIC_HTML = """<!DOCTYPE html>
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
        <div class="badge">الكاميرا: <span id="st-cam">-</span></div>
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
        document.getElementById('st-cam').textContent = d.state.camera_online ? 'متصلة ✓' : ('منقطعة (' + d.state.camera_down_sec + 's)');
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


def update_stream_frame(frame: np.ndarray, quality: int = 85) -> None:
    """
    ضغط الإطار المرسوم إلى JPEG وحفظه في الذاكرة ليُعرض فورياً للعملاء.
    يرسم شريطاً أحمر أسفل الصورة مؤقتاً إذا وُجد خطأ برمجي حديث.
    """
    global _latest_jpeg_frame
    try:
        err_txt = get_active_screen_error(max_age_sec=10.0)
        if err_txt:
            fh, fw = frame.shape[:2]
            cv2.rectangle(frame, (0, fh - 32), (fw, fh), (0, 0, 180), -1)
            cv2.putText(frame, f"ERR: {err_txt}", (10, fh - 10), cv2.FONT_HERSHEY_SIMPLEX, 0.55, (255, 255, 255), 1)

        ok, buf = cv2.imencode(".jpg", frame, [int(cv2.IMWRITE_JPEG_QUALITY), quality])
        if ok:
            with _frame_lock:
                _latest_jpeg_frame = buf.tobytes()
    except Exception as e:
        log_error("update_stream_frame", e)


def create_placeholder_frame(message: str) -> np.ndarray:
    """إنشاء إطار بديل داكن يحمل رسالة حالة (مثل انتظار الكاميرا أو انقطاع البث)."""
    img = np.zeros((540, 960, 3), dtype=np.uint8)
    img[:] = (30, 25, 20)
    cv2.putText(img, message, (50, 270), cv2.FONT_HERSHEY_SIMPLEX, 0.8, (255, 255, 255), 2, cv2.LINE_AA)
    return img


class SnapshotHTTPHandler(BaseHTTPRequestHandler):
    """معالج طلبات HTTP لواجهة التشخيص، وحالة JSON، وصور البث."""

    def setup(self):
        """ضبط مهلة قصيرة للمقبس لمنع بقاء الاتصالات الميتة مفتوحة."""
        super().setup()
        self.request.settimeout(8.0)

    def _send_cors_header(self) -> None:
        """إرسال ترويسة CORS فقط للنطاقات المحلية المصرح بها."""
        origin = self.headers.get("Origin")
        if origin and origin in ALLOWED_CORS_ORIGINS:
            self.send_header("Access-Control-Allow-Origin", origin)
            self.send_header("Vary", "Origin")

    def _serve_diagnostics(self) -> None:
        """توليد وإرسال رد /diagnostics.json مع حساب مدة الانقطاع لحظياً."""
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

        errors, events = get_recent_logs()
        payload = json.dumps(
            {"state": state_snap, "errors": errors, "events": events},
            ensure_ascii=False,
        ).encode("utf-8")

        self.send_response(200)
        self.send_header("Content-Type", "application/json; charset=utf-8")
        self.send_header("Cache-Control", "no-store")
        self._send_cors_header()
        self.end_headers()
        self.wfile.write(payload)

    def _serve_single_frame(self) -> None:
        """إرسال أحدث لقطة JPEG معالجة عبر المسار /frame.jpg."""
        with _frame_lock:
            jpg = _latest_jpeg_frame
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

    def _serve_mjpeg_stream(self) -> None:
        """بث أحدث لقطة بشكل دوري عبر /stream.mjpg للتوافق الكامل مع وسم <img> في Laravel."""
        global _active_stream_clients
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
                with _frame_lock:
                    jpg = _latest_jpeg_frame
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

    def do_GET(self):
        """توجيه طلبات GET الواردة إلى المعالج المناسب."""
        path = self.path.split("?")[0]
        if path in ("/", "/index.html"):
            self.send_response(200)
            self.send_header("Content-Type", "text/html; charset=utf-8")
            self.send_header("Content-Length", str(len(_DIAGNOSTIC_HTML)))
            self.end_headers()
            self.wfile.write(_DIAGNOSTIC_HTML)
        elif path == "/diagnostics.json":
            self._serve_diagnostics()
        elif path == "/frame.jpg":
            self._serve_single_frame()
        elif path == "/stream.mjpg":
            self._serve_mjpeg_stream()
        else:
            self.send_response(404)
            self.end_headers()

    def log_message(self, format, *args):
        """كتم سجلات HTTP المتكررة للحفاظ على نظافة الطرفية."""
        return


def start_stream_server(port: int = STREAM_PORT) -> None:
    """تشغيل خادم العرض في خيط خلفي (Daemon Thread) على العنوان المحلي 127.0.0.1."""
    update_stream_frame(create_placeholder_frame("Starting Classroom Snapshot Scanner..."))
    server = ThreadingHTTPServer(("127.0.0.1", port), SnapshotHTTPHandler)
    threading.Thread(target=server.serve_forever, daemon=True).start()
    log_event(f"Server ready at http://127.0.0.1:{port}/")
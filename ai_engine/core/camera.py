"""
وحدة التقاط الصور عالية الدقة (High-Resolution Snapshot Grabber).
تدعم كاميرات الهاتف (IP Webcam Pro عبر /photo.jpg) مع دعم احتياطي لـ USB و RTSP.
"""
import os
import time
import urllib.request
import urllib.parse

import cv2
import numpy as np

from core.config import SNAPSHOT_TIMEOUT_SEC
from core.state import log_event, update_engine_state


def normalize_snapshot_source(src: int | str) -> int | str:
    """
    تطبيع مصدر الكاميرا القادم من قاعدة البيانات:
    - تحويل النصوص الرقمية مثل '0' إلى عدد صحيح لكاميرا USB.
    - تحويل روابط البث المضغوط (/video أو /videofeed) تلقائياً إلى (/photo.jpg)
      للحصول على صورة فوتوغرافية كاملة الدقة.
    """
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
    """ملتقط لقطات فوتوغرافية يدعم التبديل الديناميكي لمصدر الكاميرا دون إعادة تشغيل المحرك."""

    def __init__(self, src: int | str):
        """تهيئة الملتقط بالمصدر المبدئي وتحديث حالته في سجل المحرك."""
        self.raw_src = src
        self.src = normalize_snapshot_source(src)
        self.cap = None
        update_engine_state(camera_source=str(self.src))

    def switch_source(self, new_raw_src: int | str) -> None:
        """التبديل الفوري إلى مصدر كاميرا جديد عند تغييره من لوحة Laravel."""
        if new_raw_src == self.raw_src:
            return
        self.release()
        self.raw_src = new_raw_src
        self.src = normalize_snapshot_source(new_raw_src)
        update_engine_state(camera_source=str(self.src))
        log_event(f"Switched camera source -> {self.src}")

    def _is_http_image(self) -> bool:
        """التحقق مما إذا كان المصدر الحالي رابط صورة HTTP/HTTPS."""
        return isinstance(self.src, str) and self.src.lower().startswith(("http://", "https://"))

    def capture(self) -> tuple[bool, np.ndarray | None, str]:
        """
        التقاط صورة واحدة عالية الدقة وإرجاع ثلاثية:
        (حالة النجاح bool, مصفوفة الصورة BGR أو None, رسالة الخطأ إن وجدت).
        """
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

        # الوضع الاحتياطي: كاميرا USB محلية أو بث RTSP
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

            # تفريغ الإطارات القديمة من المخزن المؤقت لأخذ أحدث لقطة فعلية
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
        """تحرير مقبض الكاميرا المفتوح (إن وُجد) بأمان عند الإغلاق أو تبديل المصدر."""
        if self.cap is not None:
            try:
                self.cap.release()
            except Exception:
                pass
            self.cap = None
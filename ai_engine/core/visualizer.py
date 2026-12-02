"""
وحدة الرسم والعرض البصري (Visualizer & Cached Arabic Labels).
تحوّل اللقطات عالية الدقة إلى إطار عرض خفيف (1280px) مع مربعات وشارات عربية واضحة.
"""
import os
import cv2
import numpy as np

from core.config import DISPLAY_MAX_WIDTH
from core.state import log_error


def _load_arabic_font():
    """البحث عن أول خط نظام يدعم اللغة العربية وتحميله بحجم مقروء."""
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

    _PIL_AVAILABLE = True
    _CACHED_FONT = _load_arabic_font()
except Exception:
    _PIL_AVAILABLE = False
    _CACHED_FONT = None

try:
    import arabic_reshaper
    from bidi.algorithm import get_display

    _ARABIC_SHAPER_AVAILABLE = True
except ImportError:
    _ARABIC_SHAPER_AVAILABLE = False

_LABEL_BITMAP_CACHE: dict[tuple[str, tuple[int, int, int]], np.ndarray] = {}


def prepare_display_frame(frame: np.ndarray, max_width: int = DISPLAY_MAX_WIDTH) -> tuple[np.ndarray, float]:
    """
    إنشاء نسخة مقلّصة من الصورة للعرض السريع في المتصفح (بحد أقصى max_width)،
    وإرجاع (إطار العرض BGR, معامل التصغير disp_scale) لتحويل إحداثيات المربعات بدقة.
    """
    h, w = frame.shape[:2]
    disp_scale = min(1.0, max_width / float(max(1, w)))
    if disp_scale < 1.0:
        vis = cv2.resize(frame, (int(w * disp_scale), int(h * disp_scale)), interpolation=cv2.INTER_AREA)
    else:
        vis = frame.copy()
    return vis, disp_scale


def _get_label_badge(text: str, color: tuple[int, int, int]) -> np.ndarray:
    """توليد بطاقة نصية عربية ملونة وتخزينها في الذاكرة المؤقتة لتسريع الرسم المتكرر."""
    key = (text, color)
    if key in _LABEL_BITMAP_CACHE:
        return _LABEL_BITMAP_CACHE[key]
    if len(_LABEL_BITMAP_CACHE) > 400:
        _LABEL_BITMAP_CACHE.clear()

    if _PIL_AVAILABLE and _CACHED_FONT is not None:
        try:
            disp = get_display(arabic_reshaper.reshape(text)) if _ARABIC_SHAPER_AVAILABLE else text
            bbox = ImageDraw.Draw(Image.new("RGB", (1, 1))).textbbox((0, 0), disp, font=_CACHED_FONT)
            tw = max(24, int(bbox[2] - bbox[0] + 14))
            th = max(22, int(bbox[3] - bbox[1] + 8))
            pil = Image.new("RGB", (tw, th), (color[2], color[1], color[0]))
            ImageDraw.Draw(pil).text((7 - bbox[0], 4 - bbox[1]), disp, font=_CACHED_FONT, fill=(255, 255, 255))
            bgr = cv2.cvtColor(np.array(pil), cv2.COLOR_RGB2BGR)
            _LABEL_BITMAP_CACHE[key] = bgr
            return bgr
        except Exception as e:
            log_error("_get_label_badge", e)

    bgr = np.full((24, 200, 3), color, dtype=np.uint8)
    cv2.putText(bgr, text, (5, 17), cv2.FONT_HERSHEY_SIMPLEX, 0.5, (255, 255, 255), 1)
    _LABEL_BITMAP_CACHE[key] = bgr
    return bgr


def draw_label(frame: np.ndarray, text: str, pos: tuple[int, int], color: tuple[int, int, int]) -> np.ndarray:
    """لصق الشارة النصية في الإحداثي المحدد داخل حدود الإطار دون تجاوز الحواف."""
    fh, fw = frame.shape[:2]
    badge = _get_label_badge(text, color)
    bh, bw = min(badge.shape[0], fh), min(badge.shape[1], fw)
    x1 = max(0, min(int(pos[0]), fw - bw))
    y1 = max(0, min(int(pos[1]), fh - bh))
    frame[y1 : y1 + bh, x1 : x1 + bw] = badge[:bh, :bw]
    return frame


def draw_face_annotation(
    vis_frame: np.ndarray,
    bbox: tuple[int, int, int, int],
    disp_scale: float,
    label: str,
    color: tuple[int, int, int],
) -> np.ndarray:
    """تحويل إحداثيات الوجه إلى أبعاد العرض ورسم المربع والشارة العربية فوقه."""
    x, y, bw, bh = bbox
    dx, dy = int(x * disp_scale), int(y * disp_scale)
    dbw, dbh = max(12, int(bw * disp_scale)), max(12, int(bh * disp_scale))
    cv2.rectangle(vis_frame, (dx, dy), (dx + dbw, dy + dbh), color, 2)
    return draw_label(vis_frame, label, (dx, max(4, dy - 26)), color)


def draw_scan_header(
    vis_frame: np.ndarray,
    scan_count: int,
    orig_w: int,
    orig_h: int,
    elapsed_ms: int,
    faces_count: int,
    matched_count: int,
    scan_ts: str,
) -> np.ndarray:
    """رسم شريط الحالة العلوي على الصورة (رقم المسحة، الدقة الفعلية، الزمن، والعدد)."""
    cv2.rectangle(vis_frame, (0, 0), (vis_frame.shape[1], 34), (15, 23, 42), -1)
    text = (
        f"SCAN #{scan_count} | {orig_w}x{orig_h} | {elapsed_ms}ms | "
        f"Faces: {faces_count} | Matched: {matched_count} | {scan_ts}"
    )
    cv2.putText(vis_frame, text, (12, 23), cv2.FONT_HERSHEY_SIMPLEX, 0.58, (56, 189, 248), 2, cv2.LINE_AA)
    return vis_frame
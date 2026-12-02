"""
محرك كشف الوجوه عالي الدقة (YuNet + Smart Grid Tiling) واستخراج البصمة (ArcFace 512-D).
مبسّط ومجرّد من فلاتر الحدة الصارمة ليعمل بثبات من القرب حتى 7-8 أمتار.
"""
import os
from pathlib import Path
import cv2
import numpy as np

import settings as config

ARCFACE_TEMPLATE = np.array(
    [
        [38.2946, 51.6963],
        [73.5318, 51.5014],
        [56.0252, 71.7366],
        [41.5493, 92.3655],
        [70.7299, 92.2041],
    ],
    dtype=np.float32,
)

FACE_MARGIN = 0.22
# عتبة كشف منخفضة نسبياً لالتقاط الوجوه البعيدة قبل المطابقة
YUNET_SCORE_THRESHOLD = 0.55


def get_distance_level(face_width: int, frame_width: int) -> str:
    """تصنيف نسبي لمسافة الوجه بناءً على عرضه مقارنة بعرض الصورة."""
    ratio = face_width / float(max(1, frame_width))
    if ratio >= 0.045:
        return "near"
    if ratio >= 0.022:
        return "medium"
    return "far"


def boxes_overlap(
    box_a: tuple[int, int, int, int],
    box_b: tuple[int, int, int, int],
    pad_ratio: float = 0.10,
) -> bool:
    ax, ay, aw, ah = box_a
    bx, by, bw, bh = box_b
    pad_ax, pad_ay = aw * pad_ratio, ah * pad_ratio
    pad_bx, pad_by = bw * pad_ratio, bh * pad_ratio
    return not (
        (ax + aw + pad_ax) <= (bx - pad_bx)
        or (bx + bw + pad_bx) <= (ax - pad_ax)
        or (ay + ah + pad_ay) <= (by - pad_by)
        or (by + bh + pad_by) <= (ay - pad_ay)
    )


def crop_face_with_margin(
    frame: np.ndarray,
    bbox: tuple[int, int, int, int],
    margin: float = FACE_MARGIN,
) -> np.ndarray:
    h, w = frame.shape[:2]
    x, y, bw, bh = bbox
    mx = int(bw * margin)
    my = int(bh * margin)
    x1 = max(0, x - mx)
    y1 = max(0, y - my)
    x2 = min(w, x + bw + mx)
    y2 = min(h, y + bh + my)
    crop = frame[y1:y2, x1:x2]
    if crop.size > 0:
        return crop
    return frame[max(0, y):min(h, y + bh), max(0, x):min(w, x + bw)]

def is_good_for_enrollment(
    frame_shape: tuple[int, ...],
    det: np.ndarray,
    min_px: int = 45,
    strict: bool = False,
) -> tuple[bool, str]:
    """
    strict=False -> وضع متراخٍ (لإنشاء البروفايل والعينة الأولى لكل مسافة).
    strict=True  -> وضع صارم (للعينة الثانية فما فوق لنفس المسافة).
    """
    h, w = frame_shape[:2]
    x, y, bw, bh = int(det[0]), int(det[1]), int(det[2]), int(det[3])
    score = float(det[14]) if len(det) > 14 else 1.0

    # القيم: (صارم  if strict else  متراخٍ) — يمكنك تعديلها بسهولة
    min_score = 0.80 if strict else 0.75
    max_roll  = 0.25 if strict else 0.35
    max_yaw   = 0.30 if strict else 0.60
    min_eye_w = 0.22 if strict else 0.18

    if bw < min_px or bh < min_px:
        return False, "بعيد عن حد التسجيل"

    if score < min_score:
        return False, "كشف غير واثق"

    margin = 5
    if x < margin or y < margin or (x + bw) > (w - margin) or (y + bh) > (h - margin):
        return False, "عند حافة الكاميرا"

    pts = det[4:14].reshape(5, 2).astype(np.float32)
    r_eye, l_eye, nose, r_mouth, l_mouth = pts[0], pts[1], pts[2], pts[3], pts[4]

    eye_dx = float(l_eye[0] - r_eye[0])
    if eye_dx < (bw * min_eye_w):
        return False, "وجه جانبي"

    # ميلان الرأس الجانبي (Roll)
    eye_dy = abs(float(l_eye[1] - r_eye[1]))
    if (eye_dy / eye_dx) > max_roll:
        return False, "الرأس مائل"

    # الالتفات يمين/يسار (Yaw)
    dist_r = float(nose[0] - r_eye[0])
    dist_l = float(l_eye[0] - nose[0])
    if dist_r <= 0 or dist_l <= 0 or (abs(dist_r - dist_l) / eye_dx) > max_yaw:
        return False, "انظر للأمام"

    # فحص بسيط للانحناء (العينان فوق الأنف، والأنف فوق الفم)
    eye_mid_y = float(r_eye[1] + l_eye[1]) / 2.0
    mouth_mid_y = float(r_mouth[1] + l_mouth[1]) / 2.0
    if not (eye_mid_y < nose[1] < mouth_mid_y):
        return False, "الرأس منحنٍ"

    return True, "OK"


def _nms_detections(dets: np.ndarray, iou_threshold: float = 0.40) -> np.ndarray:
    if dets is None or len(dets) == 0:
        return np.empty((0, 15), dtype=np.float32)

    dets = np.asarray(dets, dtype=np.float32)
    x1 = dets[:, 0]
    y1 = dets[:, 1]
    x2 = dets[:, 0] + dets[:, 2]
    y2 = dets[:, 1] + dets[:, 3]
    scores = dets[:, 14]
    areas = np.maximum(1.0, (x2 - x1) * (y2 - y1))

    order = scores.argsort()[::-1]
    keep = []

    while order.size > 0:
        i = order[0]
        keep.append(i)
        if order.size == 1:
            break

        xx1 = np.maximum(x1[i], x1[order[1:]])
        yy1 = np.maximum(y1[i], y1[order[1:]])
        xx2 = np.minimum(x2[i], x2[order[1:]])
        yy2 = np.minimum(y2[i], y2[order[1:]])

        inter = np.maximum(0.0, xx2 - xx1) * np.maximum(0.0, yy2 - yy1)
        iou = inter / (areas[i] + areas[order[1:]] - inter + 1e-6)
        order = order[np.where(iou <= iou_threshold)[0] + 1]

    return dets[keep]


class FaceEngine:
    def __init__(self, yunet_path: Path | None = None, arcface_path: Path | None = None):
        self.yunet_path = Path(
            yunet_path or getattr(config, "YUNET_MODEL", Path("models/face_detection_yunet_2023mar.onnx"))
        )
        self.arcface_path = Path(
            arcface_path or getattr(config, "ARCFACE_MODEL", Path("models/w600k_r50.onnx"))
        )

        if not self.yunet_path.exists():
            raise FileNotFoundError(f"نموذج YuNet غير موجود: {self.yunet_path}")
        if not self.arcface_path.exists():
            raise FileNotFoundError(f"نموذج ArcFace غير موجود: {self.arcface_path}")

        self.detector = cv2.FaceDetectorYN.create(
            str(self.yunet_path),
            "",
            (320, 320),
            YUNET_SCORE_THRESHOLD,
            0.3,
            5000,
        )

        self.use_ort = False
        try:
            import onnxruntime as ort

            sess_options = ort.SessionOptions()
            sess_options.intra_op_num_threads = max(2, (os.cpu_count() or 4) // 2)
            self.session = ort.InferenceSession(
                str(self.arcface_path),
                sess_options=sess_options,
                providers=["CPUExecutionProvider"],
            )
            inp = self.session.get_inputs()[0]
            self.input_name = inp.name
            self.input_shape = inp.shape
            self.use_ort = True
        except ImportError:
            self.net = cv2.dnn.readNetFromONNX(str(self.arcface_path))
            self.input_shape = [1, 3, 112, 112]

    def _detect_single(self, img: np.ndarray) -> np.ndarray:
        h, w = img.shape[:2]
        self.detector.setInputSize((w, h))
        _, faces = self.detector.detect(img)
        if faces is None or len(faces) == 0:
            return np.empty((0, 15), dtype=np.float32)
        return faces.astype(np.float32)

    def detect_high_res(self, frame: np.ndarray, tile_max_dim: int = 1280) -> np.ndarray:
        """
        مسح شبكي متداخل (SAHI-style) يجمع بين:
        - مسح شامل للوجوه القريبة والكبيرة.
        - تقسيم الصورة إلى شرائح متداخلة لاكتشاف الوجوه البعيدة حتى 7-8 أمتار بدقتها الكاملة.
        """
        h, w = frame.shape[:2]
        all_dets = []

        # 1. مسح شامل للصورة كاملة (مصغّر فقط إذا تجاوزت 1280px)
        if max(w, h) > tile_max_dim:
            ov_scale = tile_max_dim / float(max(w, h))
            ov_img = cv2.resize(
                frame,
                (int(w * ov_scale), int(h * ov_scale)),
                interpolation=cv2.INTER_AREA,
            )
            ov_dets = self._detect_single(ov_img)
            if len(ov_dets) > 0:
                ov_dets[:, 0:4] /= ov_scale
                ov_dets[:, 4:14] /= ov_scale
                all_dets.append(ov_dets)
        else:
            full_dets = self._detect_single(frame)
            if len(full_dets) > 0:
                all_dets.append(full_dets)

        # 2. تقسيم شبكي متداخل حسب دقة الصورة
        if w >= 2600:
            cols, rows, upscale = 3, 2, 1.0  # 4K / 12MP
        elif w >= 1400:
            cols, rows, upscale = 2, 2, 1.0  # 1080p / 2K
        else:
            cols, rows, upscale = 2, 1, 1.5  # 720p (تكبير خفيف للمسافات البعيدة)

        overlap_x = int((w / cols) * 0.22)
        overlap_y = int((h / rows) * 0.22)
        step_x = w // cols
        step_y = h // rows

        for r in range(rows):
            ty1 = max(0, r * step_y - (overlap_y if r > 0 else 0))
            ty2 = min(h, (r + 1) * step_y + (overlap_y if r < rows - 1 else 0))
            for c in range(cols):
                tx1 = max(0, c * step_x - (overlap_x if c > 0 else 0))
                tx2 = min(w, (c + 1) * step_x + (overlap_x if c < cols - 1 else 0))

                tile = frame[ty1:ty2, tx1:tx2]
                th, tw = tile.shape[:2]
                if tw < 160 or th < 120:
                    continue

                if upscale > 1.0:
                    t_scale = upscale
                    tile_in = cv2.resize(
                        tile,
                        (int(tw * t_scale), int(th * t_scale)),
                        interpolation=cv2.INTER_LINEAR,
                    )
                elif max(tw, th) > tile_max_dim:
                    t_scale = tile_max_dim / float(max(tw, th))
                    tile_in = cv2.resize(
                        tile,
                        (int(tw * t_scale), int(th * t_scale)),
                        interpolation=cv2.INTER_AREA,
                    )
                else:
                    t_scale = 1.0
                    tile_in = tile

                tile_dets = self._detect_single(tile_in)
                if len(tile_dets) == 0:
                    continue

                mapped = []
                in_h, in_w = tile_in.shape[:2]
                for det in tile_dets:
                    dx, dy, dw, dh = det[0], det[1], det[2], det[3]
                    if (tx1 > 0 and dx < 6) or (tx2 < w and (dx + dw) > (in_w - 6)):
                        continue
                    if (ty1 > 0 and dy < 6) or (ty2 < h and (dy + dh) > (in_h - 6)):
                        continue

                    d = det.copy()
                    d[0] = (dx / t_scale) + tx1
                    d[1] = (dy / t_scale) + ty1
                    d[2] = dw / t_scale
                    d[3] = dh / t_scale
                    for k in range(4, 14, 2):
                        d[k] = (d[k] / t_scale) + tx1
                        d[k + 1] = (d[k + 1] / t_scale) + ty1
                    mapped.append(d)

                if mapped:
                    all_dets.append(np.vstack(mapped))

        if not all_dets:
            return np.empty((0, 15), dtype=np.float32)

        return _nms_detections(np.vstack(all_dets), iou_threshold=0.40)

    def align_face(self, frame: np.ndarray, landmarks: np.ndarray) -> np.ndarray:
        pts = landmarks.reshape(5, 2).astype(np.float32)
        M, _ = cv2.estimateAffinePartial2D(pts, ARCFACE_TEMPLATE, method=cv2.LMEDS)
        if M is None or np.isnan(M).any():
            h, w = frame.shape[:2]
            x1 = max(0, int(np.min(pts[:, 0])))
            y1 = max(0, int(np.min(pts[:, 1])))
            x2 = min(w, int(np.max(pts[:, 0])))
            y2 = min(h, int(np.max(pts[:, 1])))
            crop = frame[y1:max(y1 + 1, y2), x1:max(x1 + 1, x2)]
            if crop.size == 0:
                return np.zeros((112, 112, 3), dtype=np.uint8)
            return cv2.resize(crop, (112, 112), interpolation=cv2.INTER_CUBIC)
        return cv2.warpAffine(
            frame, M, (112, 112), flags=cv2.INTER_CUBIC, borderValue=0.0
        )

    def embed(self, frame: np.ndarray, det: np.ndarray) -> np.ndarray:
        aligned = self.align_face(frame, det[4:14])
        rgb = cv2.cvtColor(aligned, cv2.COLOR_BGR2RGB).astype(np.float32)
        blob = (rgb - 127.5) / 127.5

        if len(self.input_shape) == 4 and self.input_shape[-1] == 3:
            blob = blob[None, ...]
        else:
            blob = np.transpose(blob, (2, 0, 1))[None, ...]

        if self.use_ort:
            feat = self.session.run(None, {self.input_name: blob})[0][0]
        else:
            self.net.setInput(blob)
            feat = self.net.forward()[0]

        feat = np.asarray(feat, dtype=np.float32).flatten()
        norm = float(np.linalg.norm(feat))
        if norm > 1e-8:
            return (feat / norm).astype(np.float32)
        return np.zeros((512,), dtype=np.float32)
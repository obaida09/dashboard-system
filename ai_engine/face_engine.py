"""كشف الوجوه (YuNet) واستخراج البصمة (ArcFace)."""
import cv2
import numpy as np
import onnxruntime as ort

import settings as config

# النقاط الخمس القياسية لوجه ArcFace بحجم 112×112
_ARCFACE_TEMPLATE = np.array(
    [[38.2946, 51.6963], [73.5318, 51.5014], [56.0252, 71.7366],
     [41.5493, 92.3655], [70.7299, 92.2041]], dtype=np.float32)


class FaceEngine:
    def __init__(self):
        for p in (config.YUNET_MODEL, config.ARCFACE_MODEL):
            if not p.exists():
                raise FileNotFoundError(
                    f"النموذج غير موجود: {p}\nراجع README.md لتحميل النماذج.")
        self.detector = cv2.FaceDetectorYN.create(
            str(config.YUNET_MODEL), "", (320, 320),
            config.DET_SCORE_THRESHOLD, 0.3, 5000)
        self.session = ort.InferenceSession(
            str(config.ARCFACE_MODEL), providers=["CPUExecutionProvider"])
        self.input_name = self.session.get_inputs()[0].name

    def detect(self, frame: np.ndarray) -> np.ndarray:
        """يعيد مصفوفة وجوه: كل صف = x,y,w,h + 10 قيم landmarks + score."""
        h, w = frame.shape[:2]
        self.detector.setInputSize((w, h))
        _, faces = self.detector.detect(frame)
        return faces if faces is not None else np.empty((0, 15), np.float32)

    def embed(self, frame: np.ndarray, face: np.ndarray) -> np.ndarray:
        """يحاذي الوجه ويعيد بصمة 512 مطبَّعة (L2)."""
        landmarks = face[4:14].reshape(5, 2).astype(np.float32)
        m, _ = cv2.estimateAffinePartial2D(landmarks, _ARCFACE_TEMPLATE)
        aligned = cv2.warpAffine(frame, m, (112, 112), borderValue=0)
        rgb = cv2.cvtColor(aligned, cv2.COLOR_BGR2RGB).astype(np.float32)
        blob = ((rgb - 127.5) / 127.5).transpose(2, 0, 1)[None]
        out = self.session.run(None, {self.input_name: blob})[0][0]
        return (out / np.linalg.norm(out)).astype(np.float32)


def distance_level(face_width: int, frame_width: int) -> str:
    ratio = face_width / frame_width
    if ratio >= config.LEVEL_NEAR_MIN:
        return "near"
    if ratio >= config.LEVEL_MEDIUM_MIN:
        return "medium"
    return "far"


def crop_face(frame: np.ndarray, face: np.ndarray) -> np.ndarray:
    """يقص الوجه مع هامش."""
    h, w = frame.shape[:2]
    x, y, fw, fh = face[:4]
    mx, my = fw * config.FACE_MARGIN, fh * config.FACE_MARGIN
    x1, y1 = int(max(0, x - mx)), int(max(0, y - my))
    x2, y2 = int(min(w, x + fw + mx)), int(min(h, y + fh + my))
    return frame[y1:y2, x1:x2]
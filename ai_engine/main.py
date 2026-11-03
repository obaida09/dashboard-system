"""
محرك الذكاء الاصطناعي للتعرف على الوجوه وتسجيل الحضور الحي (YuNet + ArcFace)
مدمج مع لوحة تحكم Laravel عبر البث المباشر MJPEG وقاعدة بيانات SQLite المشتركة.
"""
import os
import sys
import time
import math
import threading
from pathlib import Path
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer

import cv2
import numpy as np

import settings as config
import db_queries as db

# محاولة استدعاء مكتبات رسم النصوص العربية (اختياري لتحسين عرض الأسماء على الفيديو)
try:
    from PIL import Image, ImageDraw, ImageFont
    PIL_AVAILABLE = True
except ImportError:
    PIL_AVAILABLE = False

try:
    import arabic_reshaper
    from bidi.algorithm import get_display
    ARABIC_SHAPER_AVAILABLE = True
except ImportError:
    ARABIC_SHAPER_AVAILABLE = False


# ==============================================================================
# 1. إعداد سيرفر البث المباشر للويب (MJPEG HTTP Server) على المنفذ 5000
# ==============================================================================
latest_jpeg_frame = None
frame_lock = threading.Lock()


def update_stream_frame(frame: np.ndarray, quality: int = 80) -> None:
    """تحويل الإطار الحالي إلى JPEG وتحديثه ليُبث إلى متصفح لارافل."""
    global latest_jpeg_frame
    ok, buffer = cv2.imencode(".jpg", frame, [int(cv2.IMWRITE_JPEG_QUALITY), quality])
    if ok:
        with frame_lock:
            latest_jpeg_frame = buffer.tobytes()


def create_placeholder_frame(message: str) -> np.ndarray:
    """إنشاء شاشة انتظار سوداء برسالة توضيحية ريثما تفتح الكاميرا."""
    img = np.zeros((480, 854, 3), dtype=np.uint8)
    img[:] = (30, 25, 20)
    cv2.putText(
        img,
        message,
        (180, 240),
        cv2.FONT_HERSHEY_SIMPLEX,
        0.9,
        (255, 255, 255),
        2,
        cv2.LINE_AA,
    )
    return img


class MJPEGHandler(BaseHTTPRequestHandler):
    def do_GET(self):
        if self.path.startswith("/stream.mjpg"):
            self.send_response(200)
            self.send_header("Age", "0")
            self.send_header("Cache-Control", "no-cache, no-store, must-revalidate")
            self.send_header("Pragma", "no-cache")
            self.send_header("Access-Control-Allow-Origin", "*")
            self.send_header("Content-Type", "multipart/x-mixed-replace; boundary=FRAME")
            self.end_headers()
            try:
                while True:
                    with frame_lock:
                        jpg = latest_jpeg_frame
                    if jpg is not None:
                        header = (
                            f"--FRAME\r\n"
                            f"Content-Type: image/jpeg\r\n"
                            f"Content-Length: {len(jpg)}\r\n\r\n"
                        ).encode("utf-8")
                        self.wfile.write(header)
                        self.wfile.write(jpg)
                        self.wfile.write(b"\r\n")
                        self.wfile.flush()  # <-- ضروري جداً في Python 3.14 لإظهار الصورة فوراً
                    time.sleep(0.04)
            except (BrokenPipeError, ConnectionResetError):
                pass
            except Exception:
                pass
        else:
            self.send_response(404)
            self.end_headers()

    def log_message(self, format, *args):
        return


def start_stream_server(port: int = 8765) -> None:
    """تشغيل سيرفر البث في الخلفية (Daemon Thread)."""
    update_stream_frame(create_placeholder_frame("Starting AI Camera Engine..."))
    server = ThreadingHTTPServer(("127.0.0.1", port), MJPEGHandler)
    t = threading.Thread(target=server.serve_forever, daemon=True)
    t.start()
    print(f"[AI Engine] MJPEG Stream running at http://127.0.0.1:{port}/stream.mjpg")


# ==============================================================================
# 2. محاذاة الوجه واستخراج بصمة ArcFace (512-D)
# ==============================================================================
ARCFACE_SRC = np.array(
    [
        [38.2946, 51.6963],
        [73.5318, 51.5014],
        [56.0252, 71.7366],
        [41.5493, 92.3655],
        [70.7299, 92.2041],
    ],
    dtype=np.float32,
)


def align_face(frame: np.ndarray, landmarks: np.ndarray) -> np.ndarray:
    """محاذاة الوجه هندسياً إلى مقاس 112x112 بناءً على النقاط الخمس للوجه."""
    pts = landmarks.reshape(5, 2).astype(np.float32)
    M, _ = cv2.estimateAffinePartial2D(pts, ARCFACE_SRC, method=cv2.LMEDS)
    if M is None:
        x1, y1 = np.min(pts, axis=0).astype(int)
        x2, y2 = np.max(pts, axis=0).astype(int)
        crop = frame[max(0, y1):max(1, y2), max(0, x1):max(1, x2)]
        return cv2.resize(crop, (112, 112)) if crop.size else np.zeros((112, 112, 3), dtype=np.uint8)
    return cv2.warpAffine(frame, M, (112, 112), borderValue=0.0)


class ArcFaceEmbedder:
    """استخراج البصمة الرياضية (512-D) باستخدام ONNX Runtime أو OpenCV DNN."""

    def __init__(self, model_path: Path):
        self.use_ort = False
        try:
            import onnxruntime as ort
            self.session = ort.InferenceSession(
                str(model_path),
                providers=["CPUExecutionProvider"],
            )
            self.input_name = self.session.get_inputs()[0].name
            self.use_ort = True
        except ImportError:
            self.net = cv2.dnn.readNetFromONNX(str(model_path))

    def get_embedding(self, aligned_bgr: np.ndarray) -> np.ndarray:
        rgb = cv2.cvtColor(aligned_bgr, cv2.COLOR_BGR2RGB).astype(np.float32)
        blob = (rgb - 127.5) / 127.5
        blob = np.transpose(blob, (2, 0, 1))[None, ...]  # (1, 3, 112, 112)

        if self.use_ort:
            feat = self.session.run(None, {self.input_name: blob})[0][0]
        else:
            self.net.setInput(blob)
            feat = self.net.forward()[0]

        norm = np.linalg.norm(feat)
        return (feat / norm).astype(np.float32) if norm > 0 else feat.astype(np.float32)


# ==============================================================================
# 3. دوال مساعدة (المسافة، حفظ الصور، فحص المحاضرة، ورسم النصوص)
# ==============================================================================
def get_distance_level(face_width: int, frame_width: int) -> str:
    ratio = face_width / float(max(1, frame_width))
    if ratio >= config.LEVEL_NEAR_MIN:
        return "near"
    elif ratio >= config.LEVEL_MEDIUM_MIN:
        return "medium"
    return "far"


def save_face_crop(frame: np.ndarray, bbox: tuple[int, int, int, int], student_id: int, level: str) -> str:
    """قص صورة الوجه مع هامش وحفظها داخل مجلد الطالب."""
    h, w = frame.shape[:2]
    x, y, bw, bh = bbox
    mx = int(bw * config.FACE_MARGIN)
    my = int(bh * config.FACE_MARGIN)

    x1 = max(0, x - mx)
    y1 = max(0, y - my)
    x2 = min(w, x + bw + mx)
    y2 = min(h, y + bh + my)

    crop = frame[y1:y2, x1:x2]
    student_dir = config.FACES_DIR / f"student_{student_id:04d}"
    student_dir.mkdir(parents=True, exist_ok=True)

    filename = f"{level}_{int(time.time() * 1000)}.jpg"
    full_path = student_dir / filename
    cv2.imwrite(str(full_path), crop)

    # إرجاع المسار النسبي ليتمكن لارافل وبايثون من قراءته بسهولة
    return str(full_path.relative_to(config.BASE_DIR))


def check_has_running_lecture() -> bool:
    """يتحقق مما إذا كانت هناك محاضرة جارية حالياً في قاعدة بيانات لارافل."""
    if hasattr(db, "has_running_lecture"):
        return db.has_running_lecture()
    try:
        with db.connect() as conn:
            row = conn.execute("SELECT 1 FROM lectures WHERE status = 'running' LIMIT 1").fetchone()
            return row is not None
    except Exception:
        return True


def draw_label(frame: np.ndarray, text: str, pos: tuple[int, int], color: tuple[int, int, int]) -> np.ndarray:
    """رسم اسم الطالب والنتيجة على الإطار (يدعم العربية إن توفرت المكتبات)."""
    x, y = pos
    if PIL_AVAILABLE:
        try:
            display_text = text
            if ARABIC_SHAPER_AVAILABLE:
                display_text = get_display(arabic_reshaper.reshape(text))

            img_pil = Image.fromarray(cv2.cvtColor(frame, cv2.COLOR_BGR2RGB))
            draw = ImageDraw.Draw(img_pil)
            font_path = "C:/Windows/Fonts/arial.ttf"
            font = ImageFont.truetype(font_path, 18) if os.path.exists(font_path) else ImageFont.load_default()

            bbox = draw.textbbox((x, y), display_text, font=font)
            draw.rectangle([bbox[0] - 4, bbox[1] - 2, bbox[2] + 4, bbox[3] + 2], fill=(color[2], color[1], color[0]))
            draw.text((x, y), display_text, font=font, fill=(255, 255, 255))
            return cv2.cvtColor(np.array(img_pil), cv2.COLOR_RGB2BGR)
        except Exception:
            pass

    # بديل سريع في حال عدم توفر خطوط PIL
    cv2.rectangle(frame, (x, max(0, y - 22)), (x + 180, y + 4), color, -1)
    cv2.putText(frame, text, (x + 4, y - 4), cv2.FONT_HERSHEY_SIMPLEX, 0.55, (255, 255, 255), 2)
    return frame


# ==============================================================================
# 4. كلاس تتبع الوجوه اللحظي (Face Track)
# ==============================================================================
class FaceTrack:
    def __init__(self, track_id: int, bbox: tuple[int, int, int, int], now: float):
        self.track_id = track_id
        self.bbox = bbox
        self.last_seen = now
        self.student_id = None
        self.name = "جاري الفحص..."
        self.similarity = 0.0
        self.unknown_streak = 0
        self.last_sample_time = 0.0
        self.last_attendance_sync = 0.0

    @property
    def center(self) -> tuple[float, float]:
        x, y, w, h = self.bbox
        return (x + w / 2.0, y + h / 2.0)


# ==============================================================================
# 5. الحلقة الرئيسية للتشغيل والمعالجة
# ==============================================================================
def main():
    # التأكد من وجود مجلدات حفظ الوجوه
    config.FACES_DIR.mkdir(parents=True, exist_ok=True)

    # 1. تشغيل سيرفر البث المباشر على المنفذ 5000
    start_stream_server(port=8765)

    # 2. التحقق من وجود ملفات نماذج الذكاء الاصطناعي
    if not config.YUNET_MODEL.exists() or not config.ARCFACE_MODEL.exists():
        msg = "Models not found in ai_engine/models!"
        print(f"[AI Engine Error] {msg}")
        update_stream_frame(create_placeholder_frame(msg))
        time.sleep(10)
        return

    # 3. تهيئة كاشف الوجوه YuNet ومستخرج البصمات ArcFace
    detector = cv2.FaceDetectorYN.create(
        str(config.YUNET_MODEL),
        "",
        (320, 320),
        config.DET_SCORE_THRESHOLD,
        0.3,
        5000,
    )
    embedder = ArcFaceEmbedder(config.ARCFACE_MODEL)

    # 4. جلب مصدر الكاميرا النشط من القاعة المفتوحة في لارافل
    cam_source = db.get_active_camera_source()
    print(f"[AI Engine] Opening camera source: {cam_source}")
    cap = cv2.VideoCapture(cam_source)

    if not cap.isOpened():
        print(f"[AI Engine] Fallback to default webcam 0...")
        cap = cv2.VideoCapture(0)

    if not cap.isOpened():
        update_stream_frame(create_placeholder_frame("Camera Connection Failed!"))
        print("[AI Engine Error] Could not open any camera.")
        time.sleep(5)
        return

    # 5. تحميل البصمات وأسماء الطلاب من قاعدة البيانات
    gallery_embs, gallery_ids = db.load_gallery()
    student_names = {row["id"]: row["name"] for row in db.list_students()}
    sample_counts_cache = {}
    last_db_reload = time.time()

    tracks: list[FaceTrack] = []
    next_track_id = 1
    frame_idx = 0

    print("[AI Engine] Processing started successfully.")

    try:
        while True:
            ret, frame = cap.read()
            if not ret or frame is None:
                update_stream_frame(create_placeholder_frame("Reconnecting to Camera..."))
                time.sleep(0.5)
                continue

            frame_idx += 1
            now = time.time()
            h, w = frame.shape[:2]

            # فحص دوري (كل 90 إطار ~ 3 ثوانٍ):
            # أ) هل تم إغلاق المحاضرة من لوحة تحكم لارافل؟
            # ب) تحديث أسماء الطلاب والبصمات في حال عدّلها المقرر من لوحة التحكم
            if frame_idx % 90 == 0:
                if not check_has_running_lecture():
                    print("[AI Engine] No running lecture found. Shutting down cleanly...")
                    update_stream_frame(create_placeholder_frame("Lecture Ended."))
                    break

                if now - last_db_reload >= 5.0:
                    gallery_embs, gallery_ids = db.load_gallery()
                    student_names = {row["id"]: row["name"] for row in db.list_students()}
                    last_db_reload = now

            # معالجة الكشف والتعرف كل N إطار لتخفيف الحمل على المعالج
            if frame_idx % config.PROCESS_EVERY_N_FRAMES == 0:
                detector.setInputSize((w, h))
                _, faces = detector.detect(frame)
                detections = faces if faces is not None else []

                active_tracks = []
                for det in detections:
                    x, y, bw, bh = int(det[0]), int(det[1]), int(det[2]), int(det[3])
                    if bw < config.MIN_FACE_PX:
                        continue

                    landmarks = det[4:14]
                    cx, cy = x + bw / 2.0, y + bh / 2.0

                    # مطابقة الوجه مع أقرب Track موجود في الإطار السابق
                    best_track = None
                    best_dist = config.TRACK_MAX_DIST_PX
                    for tr in tracks:
                        tcx, tcy = tr.center
                        dist = math.hypot(cx - tcx, cy - tcy)
                        if dist < best_dist:
                            best_dist = dist
                            best_track = tr

                    if best_track is None:
                        best_track = FaceTrack(next_track_id, (x, y, bw, bh), now)
                        next_track_id += 1
                    else:
                        best_track.bbox = (x, y, bw, bh)
                        best_track.last_seen = now

                    # استخراج بصمة الوجه (512-D)
                    aligned = align_face(frame, landmarks)
                    emb = embedder.get_embedding(aligned)
                    level = get_distance_level(bw, w)

                    # مقارنة البصمة مع قاعدة البيانات
                    if len(gallery_embs) > 0:
                        sims = np.dot(gallery_embs, emb)
                        best_idx = int(np.argmax(sims))
                        best_sim = float(sims[best_idx])
                        matched_sid = int(gallery_ids[best_idx])
                    else:
                        best_sim = 0.0
                        matched_sid = None

                    if best_sim >= config.MATCH_THRESHOLD and matched_sid is not None:
                        # تم التعرف على الطالب بنجاح
                        best_track.student_id = matched_sid
                        best_track.similarity = best_sim
                        best_track.unknown_streak = 0
                        best_track.name = student_names.get(matched_sid, f"{config.DEFAULT_NAME_PREFIX}{matched_sid:04d}")

                        # تعزيز البصمات تلقائياً لمستويات المسافة (قريب، متوسط، بعيد)
                        if (
                            best_sim >= config.ENRICH_MIN_SIM
                            and (now - best_track.last_sample_time) >= config.SAMPLE_COOLDOWN_SEC
                        ):
                            if matched_sid not in sample_counts_cache:
                                sample_counts_cache[matched_sid] = db.count_samples_by_level(matched_sid)

                            if sample_counts_cache[matched_sid].get(level, 0) < config.MAX_SAMPLES_PER_LEVEL:
                                img_path = save_face_crop(frame, (x, y, bw, bh), matched_sid, level)
                                db.add_sample(matched_sid, emb, img_path, level, bw)
                                sample_counts_cache[matched_sid][level] = sample_counts_cache[matched_sid].get(level, 0) + 1
                                gallery_embs = np.vstack([gallery_embs, emb]) if len(gallery_embs) else emb[None, :]
                                gallery_ids = np.append(gallery_ids, matched_sid)
                                best_track.last_sample_time = now

                    elif best_sim < config.NEW_STUDENT_MAX_SIM:
                        # وجه غير معروف: نزيد عداد الإطارات المتتالية قبل تسجيله كطالب جديد
                        best_track.unknown_streak += 1
                        best_track.similarity = best_sim

                        if best_track.unknown_streak >= config.UNKNOWN_FRAMES_TO_REGISTER and best_track.student_id is None:
                            new_sid, new_name = db.add_student()
                            img_path = save_face_crop(frame, (x, y, bw, bh), new_sid, level)
                            db.add_sample(new_sid, emb, img_path, level, bw)

                            gallery_embs = np.vstack([gallery_embs, emb]) if len(gallery_embs) else emb[None, :]
                            gallery_ids = np.append(gallery_ids, new_sid)
                            student_names[new_sid] = new_name
                            sample_counts_cache[new_sid] = {lvl: (1 if lvl == level else 0) for lvl in config.LEVELS}

                            best_track.student_id = new_sid
                            best_track.name = new_name
                            best_track.similarity = 1.0
                            best_track.last_sample_time = now
                            best_track.unknown_streak = 0

                    # تسجيل وتحديث الحضور اللحظي في جدول attendances (مرة كل 10 ثوانٍ لكل طالب)
                    if best_track.student_id is not None and (now - best_track.last_attendance_sync) >= 10.0:
                        try:
                            db.record_live_attendance(best_track.student_id, best_track.similarity)
                            best_track.last_attendance_sync = now
                        except Exception as e:
                            print(f"[AI Engine Warning] Attendance sync error: {e}")

                    active_tracks.append(best_track)

                # الاحتفاظ بالمسارات النشطة فقط ضمن مهلة TRACK_TTL_SEC
                tracks = [
                    tr for tr in active_tracks
                    if (now - tr.last_seen) <= config.TRACK_TTL_SEC
                ]

            # رسم المربعات وأسماء الطلاب على الإطار
            vis_frame = frame.copy()
            for tr in tracks:
                if (now - tr.last_seen) > 0.5:
                    continue
                x, y, bw, bh = tr.bbox
                color = (34, 197, 94) if tr.student_id is not None else (0, 165, 255)
                cv2.rectangle(vis_frame, (x, y), (x + bw, y + bh), color, 2)

                label = f"{tr.name} ({int(tr.similarity * 100)}%)" if tr.student_id else "جاري التحقق..."
                vis_frame = draw_label(vis_frame, label, (x, max(25, y - 28)), color)

            # إرسال الإطار المعالج إلى المتصفح عبر MJPEG
            update_stream_frame(vis_frame)

    except KeyboardInterrupt:
        print("[AI Engine] Interrupted by user.")
    finally:
        cap.release()
        print("[AI Engine] Camera released and engine stopped.")


if __name__ == "__main__":
    main()
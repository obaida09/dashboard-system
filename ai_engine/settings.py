"""إعدادات المشروع المركزية - مربوطة مع نظام Laravel Dashboard."""
from pathlib import Path

BASE_DIR = Path(__file__).resolve().parent

# مسار مشروع لارافل وقاعدة البيانات المشتركة
LARAVEL_DIR = Path(r"C:\laravel Projects\dashboard-system")
DB_PATH = LARAVEL_DIR / "database" / "database.sqlite"

# مجلد حفظ صور الوجوه الملتقطة
DATA_DIR = BASE_DIR / "data"
FACES_DIR = BASE_DIR.parent / "public" / "faces"

# النماذج
MODELS_DIR = BASE_DIR / "models"
YUNET_MODEL = MODELS_DIR / "face_detection_yunet_2023mar.onnx"
ARCFACE_MODEL = MODELS_DIR / "w600k_r50.onnx"

# الكاميرا الافتراضية (في حال لم يتم تحديد كاميرا في القاعة داخل لارافل)
# CAMERA_SOURCE = 0
CAMERA_SOURCE = "http://192.168.0.100:8080/video"

# الكشف
DET_SCORE_THRESHOLD = 0.55
MIN_FACE_PX = 30                 # أصغر عرض للوجه يُقبل للتعرف

# مستويات المسافة (نسبة عرض الوجه إلى عرض الإطار)
LEVEL_NEAR_MIN = 0.08            # >= هذه القيمة => قريب
LEVEL_MEDIUM_MIN = 0.04          # >= هذه القيمة => متوسط، وما دونها => بعيد
LEVELS = ("near", "medium", "far")
LEVELS_AR = {"near": "قريب", "medium": "متوسط", "far": "بعيد"}

# التعرف (تشابه كوساين)
MATCH_THRESHOLD = 0.40           # أعلى منها => نفس الطالب
NEW_STUDENT_MAX_SIM = 0.30       # أقل منها بوضوح => وجه جديد
ENRICH_MIN_SIM = 0.48            # لا نضيف بصمة لطالب إلا عند ثقة عالية

# التسجيل وحفظ البصمات
UNKNOWN_FRAMES_TO_REGISTER = 4   # عدد الإطارات المتتالية قبل تسجيل وجه جديد
MAX_SAMPLES_PER_LEVEL = 2        # بصمات لكل مستوى مسافة لكل طالب
SAMPLE_COOLDOWN_SEC = 2.0        # أقل فاصل بين حفظ بصمتين لنفس الطالب
FACE_MARGIN = 0.25               # هامش حول الوجه عند حفظ الصورة

# الأداء
PROCESS_EVERY_N_FRAMES = 2
TRACK_MAX_DIST_PX = 120          # أقصى إزاحة لمركز الوجه بين إطارين
TRACK_TTL_SEC = 1.5

DEFAULT_NAME_PREFIX = "طالب_" 


# --- توافق التوقيت مع Laravel ---
# اجعلها 3 إذا كان Laravel يعمل على Asia/Baghdad، واجعلها 0 إذا كان يخزن UTC في SQLite
DB_TIMEZONE_OFFSET_HOURS = 3

# --- ضبط القاعة الكبيرة (2م إلى 8م) ---
PREFERRED_CAM_WIDTH = 1920
PREFERRED_CAM_HEIGHT = 1080
MIN_FACE_PX = 24                 # يلتقط الوجوه حتى 8 أمتار على 1080p
CLASSROOM_NEAR_MIN = 0.048       # 2 إلى 3.5 متر
CLASSROOM_MEDIUM_MIN = 0.026     # 3.5 إلى 5.5 متر
ENABLE_FAR_ZONE_TILING = True    # تكبير النصف العلوي/الخلفي من القاعة دورياً
FAR_TILE_SCALE = 1.5
FAR_TILE_EVERY_N_CYCLES = 5      # اجعلها 3 إذا أردت رفع الـ FPS على جهاز أبطأ

# --- سياسة التسجيل والأمان ---
ALLOW_AUTO_REGISTER = True
ALLOW_AUTO_REGISTER_IN_STANDBY = False
UNKNOWN_FRAMES_TO_REGISTER = 4
ENROLL_MAX_EXISTING_SIM = 0.48
ALLOWED_CORS_ORIGINS = (
    "http://127.0.0.1:8000",
    "http://localhost:8000",
    "http://127.0.0.1:8765",
    "http://localhost:8765",
)


MATCH_THRESHOLD_NEAR = 0.56
MATCH_THRESHOLD_MEDIUM = 0.53
MATCH_THRESHOLD_FAR = 0.48
DET_SCORE_THRESHOLD = 0.60
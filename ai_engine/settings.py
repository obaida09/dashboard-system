"""إعدادات المشروع المركزية - مربوطة مع نظام Laravel Dashboard."""
from pathlib import Path

BASE_DIR = Path(__file__).resolve().parent

# مسار مشروع لارافل وقاعدة البيانات المشتركة
LARAVEL_DIR = Path(r"C:\laravel Projects\dashboard-system")
DB_PATH = LARAVEL_DIR / "database" / "database.sqlite"

# مجلد حفظ صور الوجوه الملتقطة
DATA_DIR = BASE_DIR / "data"
FACES_DIR = DATA_DIR / "faces"

# النماذج
MODELS_DIR = BASE_DIR / "models"
YUNET_MODEL = MODELS_DIR / "face_detection_yunet_2023mar.onnx"
ARCFACE_MODEL = MODELS_DIR / "w600k_r50.onnx"

# الكاميرا الافتراضية (في حال لم يتم تحديد كاميرا في القاعة داخل لارافل)
CAMERA_SOURCE = 0
# CAMERA_SOURCE = "http://192.168.0.104:8080/video"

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
UNKNOWN_FRAMES_TO_REGISTER = 8   # عدد الإطارات المتتالية قبل تسجيل وجه جديد
MAX_SAMPLES_PER_LEVEL = 2        # بصمات لكل مستوى مسافة لكل طالب
SAMPLE_COOLDOWN_SEC = 2.0        # أقل فاصل بين حفظ بصمتين لنفس الطالب
FACE_MARGIN = 0.25               # هامش حول الوجه عند حفظ الصورة

# الأداء
PROCESS_EVERY_N_FRAMES = 2
TRACK_MAX_DIST_PX = 120          # أقصى إزاحة لمركز الوجه بين إطارين
TRACK_TTL_SEC = 1.5

DEFAULT_NAME_PREFIX = "طالب_" 
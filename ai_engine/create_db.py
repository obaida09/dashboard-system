"""إنشاء قاعدة البيانات (SQLite) وجداولها.

التشغيل المباشر:  python create_db.py
"""
import sqlite3

import settings as config

SCHEMA = """
CREATE TABLE IF NOT EXISTS students (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    name          TEXT    NOT NULL,
    is_default    INTEGER NOT NULL DEFAULT 1,   -- 1 = اسم افتراضي لم يُعدَّل بعد
    created_at    TEXT    NOT NULL DEFAULT (datetime('now', 'localtime'))
);

CREATE TABLE IF NOT EXISTS face_samples (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    student_id    INTEGER NOT NULL REFERENCES students(id) ON DELETE CASCADE,
    embedding     BLOB    NOT NULL,             -- 512 قيمة float32
    image_path    TEXT    NOT NULL,             -- مسار صورة الوجه (نسبي لمجلد data)
    level         TEXT    NOT NULL CHECK (level IN ('near', 'medium', 'far')),
    face_width    INTEGER NOT NULL,
    created_at    TEXT    NOT NULL DEFAULT (datetime('now', 'localtime'))
);

CREATE INDEX IF NOT EXISTS idx_samples_student ON face_samples(student_id);
"""


def init_db() -> None:
    config.DATA_DIR.mkdir(parents=True, exist_ok=True)
    config.FACES_DIR.mkdir(parents=True, exist_ok=True)
    with sqlite3.connect(config.DB_PATH) as conn:
        conn.execute("PRAGMA foreign_keys = ON")
        conn.executescript(SCHEMA)


if __name__ == "__main__":
    init_db()
    print(f"تم إنشاء قاعدة البيانات: {config.DB_PATH}")
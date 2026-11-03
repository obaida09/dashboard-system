"""أداة مقرر القسم: عرض الطلاب، تغيير الأسماء، ومشاهدة صور البصمات.

أمثلة:
    python admin.py list
    python admin.py rename 3 "أحمد علي"
    python admin.py show 3
"""
import argparse

import cv2
import numpy as np

import settings as config
import db_queries as db
from create_db import init_db


def cmd_list(_):
    rows = db.list_students()
    if not rows:
        print("لا يوجد طلاب بعد.")
        return
    print(f"{'ID':<5}{'الاسم':<22}{'افتراضي؟':<10}{'البصمات':<9}تاريخ التسجيل")
    for r in rows:
        print(f"{r['id']:<5}{r['name']:<22}{'نعم' if r['is_default'] else 'لا':<10}"
              f"{r['samples']:<9}{r['created_at']}")


def cmd_rename(args):
    if db.rename_student(args.id, args.name):
        print(f"تم تغيير اسم الطالب {args.id} إلى: {args.name}")
    else:
        print("لا يوجد طالب بهذا المعرّف.")


def cmd_show(args):
    student = db.get_student(args.id)
    if student is None:
        print("لا يوجد طالب بهذا المعرّف.")
        return
    samples = db.get_student_samples(args.id)
    print(f"الطالب {student['id']}: {student['name']} — {len(samples)} صورة")
    tiles = []
    for s in samples:
        print(f"  [{config.LEVELS_AR[s['level']]}] {config.DATA_DIR / s['image_path']}")
        img = cv2.imread(str(config.DATA_DIR / s["image_path"]))
        if img is None:
            continue
        img = cv2.resize(img, (200, 200))
        cv2.putText(img, s["level"], (6, 22), cv2.FONT_HERSHEY_SIMPLEX,
                    0.7, (0, 255, 255), 2)
        tiles.append(img)
    if not tiles:
        print("لا توجد صور لعرضها.")
        return
    per_row = 4
    while len(tiles) % per_row:
        tiles.append(np.zeros_like(tiles[0]))
    rows = [np.hstack(tiles[i:i + per_row]) for i in range(0, len(tiles), per_row)]
    cv2.imshow(f"Student {args.id}", np.vstack(rows))
    cv2.waitKey(0)
    cv2.destroyAllWindows()


def main():
    init_db()
    p = argparse.ArgumentParser(description=__doc__,
                                formatter_class=argparse.RawTextHelpFormatter)
    sub = p.add_subparsers(dest="cmd", required=True)
    sub.add_parser("list").set_defaults(func=cmd_list)
    r = sub.add_parser("rename")
    r.add_argument("id", type=int)
    r.add_argument("name")
    r.set_defaults(func=cmd_rename)
    s = sub.add_parser("show")
    s.add_argument("id", type=int)
    s.set_defaults(func=cmd_show)
    args = p.parse_args()
    args.func(args)


if __name__ == "__main__":
    main()
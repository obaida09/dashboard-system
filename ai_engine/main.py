"""
نقطة التشغيل الرئيسية لمحرك مسح القاعة الكاملة باللقطات عالية الدقة.
يدير دورة المسح، ومزامنة المعرض، وفصل الأقسام والمراحل، ومراقبة انقطاع الكاميرا،
بينما تتولى حزمة core/ جميع التفاصيل الفرعية.
"""
import os
import sys
import time
import uuid

os.environ["PYTHONIOENCODING"] = "utf-8"
try:
    if hasattr(sys.stdout, "reconfigure"):
        sys.stdout.reconfigure(encoding="utf-8", errors="replace")
    if hasattr(sys.stderr, "reconfigure"):
        sys.stderr.reconfigure(encoding="utf-8", errors="replace")
except Exception:
    pass

import cv2
import numpy as np

import db_queries as db
from face_engine import (
    FaceEngine,
    boxes_overlap,
    crop_face_with_margin,
    get_distance_level,
    is_good_for_enrollment,
)
from core.config import (
    ALLOW_AUTO_REGISTER,
    ALLOW_AUTO_REGISTER_IN_STANDBY,
    ARCFACE_MODEL,
    DEFAULT_NAME_PREFIX,
    ENRICH_MAX_DUPLICATE_SIM,
    ENRICH_MIN_SIM,
    ENROLL_MAX_EXISTING_SIM,
    ENROLL_MIN_FACE_PX,
    FACES_DIR,
    GALLERY_MAX_STALE_SEC,
    MATCH_THRESHOLD_FAR,
    MATCH_THRESHOLD_MEDIUM,
    MATCH_THRESHOLD_NEAR,
    WEAK_MATCH_SCANS_TO_CONFIRM,
    MAX_SAMPLES_PER_STUDENT,
    MIN_FACE_PX,
    SAMPLE_COOLDOWN_SEC,
    SCAN_INTERVAL_SEC,
    STREAM_PORT,
    UNKNOWN_SCANS_TO_REGISTER,
    YUNET_MODEL,
)
from core.state import log_error, log_event, update_engine_state
from core.camera import HighResSnapshotGrabber
from core.stream_server import create_placeholder_frame, start_stream_server, update_stream_frame
from core.matcher import assign_faces_one_to_one, compute_student_scores, empty_gallery, safe_load_gallery
from core.trackers import MatchConfirmationTracker, PendingCandidateTracker, PresenceTracker
from core.visualizer import draw_face_annotation, draw_scan_header, prepare_display_frame


def sync_gallery_if_needed(
    gallery_data: dict,
    gallery_ok: bool,
    gallery_last_ok_time: float,
    last_gallery_ver: tuple,
    presence_tracker: PresenceTracker,
) -> tuple[dict, bool, float, tuple]:
    """
    التحقق من تغيّر نسخة قاعدة البيانات وإعادة تحميل معرض البصمات بأمان عند الحاجة.
    إذا كانت SQLite مقفلة مؤقتاً يبقي آخر معرض سليم ويعطّل التسجيل التلقائي لحين زوال القفل.
    """
    new_ver = db.get_gallery_version()
    if new_ver == ():
        update_engine_state(gallery_ok=False)
        return gallery_data, False, gallery_last_ok_time, last_gallery_ver

    if (not gallery_ok) or (new_ver != last_gallery_ver):
        loaded = safe_load_gallery()
        if loaded is not None:
            presence_tracker.sync_lecture(loaded["running_lecture_id"])
            update_engine_state(
                samples_loaded=len(loaded["ids"]),
                students_loaded=len(loaded["student_names"]),
                lecture_running=loaded["running_lecture_id"] is not None,
                gallery_ok=True,
            )
            return loaded, True, time.time(), new_ver

        update_engine_state(gallery_ok=False)
        return gallery_data, False, gallery_last_ok_time, last_gallery_ver

    update_engine_state(gallery_ok=True)
    return gallery_data, True, time.time(), last_gallery_ver


def extract_faces_and_scores(
    engine: FaceEngine,
    frame: np.ndarray,
    gallery_data: dict,
) -> tuple[list[dict], list[tuple[int, int, int, int]]]:
    """
    كشف كل الوجوه في الصورة عالية الدقة واستخراج متجه ArcFace ودرجات التطابق لكل وجه
    دون أي فلاتر حدة تمنع المطابقة عن بُعد.
    """
    h, w = frame.shape[:2]
    raw_dets = engine.detect_high_res(frame)

    valid_dets = []
    all_boxes: list[tuple[int, int, int, int]] = []
    for det in raw_dets:
        x, y, bw, bh = int(det[0]), int(det[1]), int(det[2]), int(det[3])
        if bw >= MIN_FACE_PX and bh >= MIN_FACE_PX:
            valid_dets.append((det, (x, y, bw, bh)))
            all_boxes.append((x, y, bw, bh))

    face_items: list[dict] = []
    for det_i, (det, bbox) in enumerate(valid_dets):
        emb = engine.embed(frame, det)
        if not np.any(emb):
            continue
        level = get_distance_level(bbox[2], w)
        enroll_ok, enroll_reason = is_good_for_enrollment(frame.shape, det, min_px=ENROLL_MIN_FACE_PX)
        scores_map, max_sims, top_raw, second_raw = compute_student_scores(emb, gallery_data)
        face_items.append(
            {
                "det_i": det_i,
                "det": det,
                "bbox": bbox,
                "emb": emb,
                "level": level,
                "enroll_ok": enroll_ok,
                "enroll_reason": enroll_reason,
                "scores_map": scores_map,
                "max_sims": max_sims,
                "top_raw": top_raw,
                "second_raw": second_raw,
            }
        )
    return face_items, all_boxes


def try_enrich_student_sample(
    sid: int,
    name: str,
    sim: float,
    item: dict,
    frame: np.ndarray,
    all_boxes: list[tuple[int, int, int, int]],
    gallery_data: dict,
    last_enrich_time: dict[int, float],
    now: float,
) -> bool:
    """
    حفظ عينة إضافية متنوعة للطالب في public/faces/{student_id}/images:
    - العينة الأولى في أي مسافة (near / medium / far): تُحفظ بقواعد متراخية (sim >= 0.55, strict=False).
    - العينة الثانية فما فوق في نفس المسافة: تُحفظ بقواعد مشددة (sim >= ENRICH_MIN_SIM, strict=True).
    """
    # 1. فحص سريع للفاصل الزمني والحد الأقصى للعينات قبل أي حسابات إضافية
    if (now - last_enrich_time.get(sid, 0.0)) < SAMPLE_COOLDOWN_SEC:
        return False

    stu_counts = gallery_data["sample_counts"].get(sid, {})
    total_samples = sum(stu_counts.values())
    if total_samples >= MAX_SAMPLES_PER_STUDENT:
        return False

    bbox = item["bbox"]
    level = item["level"]
    level_count = stu_counts.get(level, 0)

    # 2. تحديد مستوى الصرامة: متراخٍ للعينة الأولى في هذه المسافة، ومشدد لما بعدها
    is_strict = level_count >= 1
    req_sim = ENRICH_MIN_SIM if is_strict else 0.55
    if sim < req_sim:
        return False

    # 3. التأكد من تنوع العينة وعدم تداخل الوجه مع وجه آخر
    best_own_sim = item["max_sims"].get(sid, sim)
    adds_variety = (total_samples < 3) or (best_own_sim <= ENRICH_MAX_DUPLICATE_SIM)
    if not adds_variety:
        return False

    is_isolated = not any(
        boxes_overlap(bbox, ob) for j, ob in enumerate(all_boxes) if j != item["det_i"]
    )
    if not is_isolated:
        return False

    # 4. فحص هندسة الوجه حسب مستوى الصرامة (مع حماية في حال عدم تمرير det)
    det = item.get("det")
    if det is not None:
        enroll_ok, _ = is_good_for_enrollment(
            frame.shape,
            det,
            min_px=ENROLL_MIN_FACE_PX,
            strict=is_strict,
        )
    else:
        enroll_ok = item["enroll_ok"]

    if not enroll_ok:
        return False

    # 5. قص الوجه وحفظه في المسار الموحّد وإضافته لقاعدة البيانات
    crop_bgr = crop_face_with_margin(frame, bbox)
    folder = str(sid)
    s_dir = FACES_DIR / folder / "images"
    s_dir.mkdir(parents=True, exist_ok=True)
    fname = f"{level}_{uuid.uuid4().hex[:8]}.jpg"

    if cv2.imwrite(str(s_dir / fname), crop_bgr):
        db.add_sample(sid, item["emb"], f"faces/{folder}/images/{fname}", level, bbox[2])
        last_enrich_time[sid] = now
        mode_tag = "strict" if is_strict else "relaxed"
        log_event(
            f"Saved sample #{total_samples + 1} ({level}/{mode_tag}, {bbox[2]}px, sim={int(sim * 100)}%) "
            f"for {name} (ID={sid})"
        )
        return True

    return False


def main() -> None:
    """تهيئة النظام وتشغيل حلقة مسح القاعة المستمرة باللقطات عالية الدقة."""
    FACES_DIR.mkdir(parents=True, exist_ok=True)
    db.init_database()

    # تنظيف أولي للبيانات الفارغة أو العينات الشاذة
    db.cleanup_empty_default_students()
    db.cleanup_orphaned_samples()
    db.clean_polluted_samples_medoid(min_self_sim=0.40)

    start_stream_server(port=STREAM_PORT)

    try:
        engine = FaceEngine(YUNET_MODEL, ARCFACE_MODEL)
    except Exception as e:
        log_error("FaceEngine Init", e)
        update_stream_frame(create_placeholder_frame(f"Model Init Failed: {e}"))
        time.sleep(10)
        return

    grabber = HighResSnapshotGrabber(db.get_active_camera_source())
    presence_tracker = PresenceTracker()
    pending_tracker = PendingCandidateTracker()
    confirm_tracker = MatchConfirmationTracker()
    last_enrich_time: dict[int, float] = {}

    # التحميل الأولي لمعرض البصمات
    gallery_data = empty_gallery()
    gallery_ok = False
    gallery_last_ok_time = 0.0
    last_gallery_ver: tuple = ()

    init_gal = safe_load_gallery()
    if init_gal is not None:
        gallery_data = init_gal
        gallery_ok = True
        gallery_last_ok_time = time.time()
        last_gallery_ver = db.get_gallery_version()
        presence_tracker.sync_lecture(gallery_data["running_lecture_id"])

    update_engine_state(
        samples_loaded=len(gallery_data["ids"]),
        students_loaded=len(gallery_data["student_names"]),
        lecture_running=gallery_data["running_lecture_id"] is not None,
        gallery_ok=gallery_ok,
    )
    log_event(
        f"Ready | Source={grabber.src} | Thresh(N/M/F)="
        f"{int(MATCH_THRESHOLD_NEAR * 100)}%/{int(MATCH_THRESHOLD_MEDIUM * 100)}%/{int(MATCH_THRESHOLD_FAR * 100)}% | "
        f"Students={len(gallery_data['student_names'])}, Samples={len(gallery_data['ids'])}"
    )

    scan_count = 0
    consecutive_failures = 0
    camera_down_since: float | None = None
    ever_connected = False

    try:
        while True:
            cycle_start = time.time()
            try:
                # 1. متابعة تغيير مصدر الكاميرا من لوحة التحكم ومزامنة المعرض
                active_src = db.get_active_camera_source()
                if active_src != grabber.raw_src:
                    grabber.switch_source(active_src)

                gallery_data, gallery_ok, gallery_last_ok_time, last_gallery_ver = sync_gallery_if_needed(
                    gallery_data, gallery_ok, gallery_last_ok_time, last_gallery_ver, presence_tracker
                )

                # 2. التقاط لقطة عالية الدقة مع مراقبة انقطاع البث لتنبيه Laravel
                ok, frame, err_msg = grabber.capture()
                if not ok or frame is None:
                    consecutive_failures += 1
                    if camera_down_since is None:
                        camera_down_since = time.time()

                    still_online = (
                        ever_connected
                        and consecutive_failures < 2
                        and (time.time() - camera_down_since) < 10.0
                    )
                    update_engine_state(
                        camera_online=still_online,
                        camera_error=err_msg or "تعذر استلام صورة من الكاميرا",
                        camera_down_since=camera_down_since,
                        consecutive_failures=consecutive_failures,
                        lecture_running=gallery_data["running_lecture_id"] is not None,
                    )
                    log_event(f"Camera offline (#{consecutive_failures}): {err_msg}")
                    update_stream_frame(create_placeholder_frame(f"Camera Offline! ({str(err_msg)[:45]})"))
                    time.sleep(2.0)
                    continue

                if camera_down_since is not None:
                    log_event(f"Camera stream restored after {int(time.time() - camera_down_since)}s.")
                ever_connected = True
                consecutive_failures = 0
                camera_down_since = None
                update_engine_state(
                    camera_online=True,
                    camera_error="",
                    camera_down_since=None,
                    camera_down_sec=0,
                    last_frame_ok_ts=time.time(),
                    consecutive_failures=0,
                )

                # 3. تحليل اللقطة وكشف الوجوه ومطابقتها حصرياً 1-to-1
                scan_count += 1
                now = time.time()
                h, w = frame.shape[:2]
                gallery_fresh = gallery_ok and ((now - gallery_last_ok_time) <= GALLERY_MAX_STALE_SEC)
                lecture_running = gallery_data["running_lecture_id"] is not None
                can_auto_register = (
                    ALLOW_AUTO_REGISTER
                    and gallery_fresh
                    and (lecture_running or ALLOW_AUTO_REGISTER_IN_STANDBY)
                )

                confirm_tracker.sync_lecture(gallery_data["running_lecture_id"])
                face_items, all_boxes = extract_faces_and_scores(engine, frame, gallery_data)
                assignments = assign_faces_one_to_one(
                    face_items, len(gallery_data["unique_ids"]) > 1, w, h
                )

                # 4. معالجة نتائج كل وجه (حضور، فصل الأقسام، تعزيز العينات، تسجيل تلقائي)
                vis_frame, disp_scale = prepare_display_frame(frame)
                matched_count = 0
                gallery_modified = False
                stage_ids = gallery_data.get("stage_student_ids", set())

                for idx, item in enumerate(face_items):
                    bbox = item["bbox"]
                    bw = bbox[2]

                    if idx in assignments:
                        sid, sim = assignments[idx]
                        name = gallery_data["student_names"].get(sid, f"{DEFAULT_NAME_PREFIX}{sid:04d}")
                        belongs_to_lecture = (not lecture_running) or (sid in stage_ids)

                        if belongs_to_lecture:
                            is_confirmed, hit_count = confirm_tracker.observe(sid, sim, scan_count)

                            if is_confirmed:
                                matched_count += 1
                                color = (34, 197, 94)  # أخضر: هوية مؤكدة
                                label = f"{name} ({int(sim * 100)}%) [{bw}px]"

                                if lecture_running:
                                    acc_mins = presence_tracker.touch(sid, now)
                                    db.record_live_attendance(sid, sim, accumulated_minutes=acc_mins)

                                if gallery_fresh and try_enrich_student_sample(
                                    sid, name, sim, item, frame, all_boxes, gallery_data, last_enrich_time, now
                                ):
                                    gallery_modified = True
                            else:
                                # مطابقة أقل من 58% في أول لقطة -> ننتظر لقطة ثانية قبل تسجيل الحضور
                                color = (0, 200, 255)
                                label = f"{name} (تأكيد {hit_count}/{WEAK_MATCH_SCANS_TO_CONFIRM}) [{int(sim * 100)}%]"
                        else:
                            # طالب معروف لكنه من قسم/مرحلة أخرى: يُمنع تسجيل حضوره وتكرار حسابه
                            color = (180, 105, 255)
                            label = f"{name} (قسم/مرحلة أخرى) [{bw}px]"
                    else:
                        color = (0, 140, 255)
                        sim_pct = int(item["top_raw"] * 100)

                        if not gallery_fresh:
                            label = f"مزامنة القاعدة... [{bw}px]"
                        elif not can_auto_register:
                            label = f"غير مسجل [{sim_pct}% | {bw}px]"
                        elif item["top_raw"] >= ENROLL_MAX_EXISTING_SIM:
                            label = f"جاري التحقق [{sim_pct}% | {bw}px]"
                        elif item["enroll_ok"]:
                            streak = pending_tracker.observe(item["emb"], scan_count)
                            if streak >= UNKNOWN_SCANS_TO_REGISTER:
                                crop_bgr = crop_face_with_margin(frame, bbox)
                                new_sid, new_name, _ = db.register_student_with_sample(
                                    embedding=item["emb"],
                                    crop_bgr=crop_bgr,
                                    level=item["level"],
                                    face_width=bw,
                                    faces_dir=FACES_DIR,
                                )
                                pending_tracker.remove_matching(item["emb"])
                                gallery_modified = True
                                matched_count += 1
                                color = (34, 197, 94)
                                label = f"{new_name} (جديد ✓) [{bw}px]"

                                if lecture_running:
                                    acc_mins = presence_tracker.touch(new_sid, now)
                                    db.record_live_attendance(new_sid, 1.0, accumulated_minutes=acc_mins)
                                log_event(f"Created profile ({item['level']}, {bw}px): {new_name} (ID={new_sid})")
                            else:
                                color = (0, 165, 255)
                                label = f"طالب جديد ({streak}/{UNKNOWN_SCANS_TO_REGISTER}) [{sim_pct}% | {bw}px]"
                        else:
                            label = f"{item['enroll_reason']} [{sim_pct}% | {bw}px]"

                    vis_frame = draw_face_annotation(vis_frame, bbox, disp_scale, label, color)

                # تحديث فوري للمعرض في الذاكرة إذا أُضيف طالب جديد أو عينة جديدة
                if gallery_modified:
                    loaded = safe_load_gallery()
                    if loaded is not None:
                        gallery_data = loaded
                        gallery_ok = True
                        gallery_last_ok_time = time.time()
                        last_gallery_ver = db.get_gallery_version()
                    else:
                        gallery_ok = False

                # 5. تحديث شريط المعلومات وخادم العرض
                elapsed_ms = int((time.time() - cycle_start) * 1000)
                scan_ts = db.app_now().strftime("%H:%M:%S")
                vis_frame = draw_scan_header(
                    vis_frame, scan_count, w, h, elapsed_ms, len(face_items), matched_count, scan_ts
                )
                update_stream_frame(vis_frame)

                update_engine_state(
                    scan_ms=elapsed_ms,
                    scan_count=scan_count,
                    last_scan_time=scan_ts,
                    faces_detected=len(face_items),
                    faces_matched=matched_count,
                    resolution=f"{w}x{h}",
                    samples_loaded=len(gallery_data["ids"]),
                    students_loaded=len(gallery_data["student_names"]),
                    lecture_running=lecture_running,
                    gallery_ok=gallery_ok,
                )
                log_event(
                    f"Scan #{scan_count} ({w}x{h}) {elapsed_ms}ms -> "
                    f"Faces={len(face_items)}, Matched={matched_count}"
                )

            except Exception as loop_err:
                log_error("Scan Loop", loop_err)

            time.sleep(max(0.3, SCAN_INTERVAL_SEC - (time.time() - cycle_start)))

    except KeyboardInterrupt:
        log_event("Stopped by user.")
    finally:
        grabber.release()


if __name__ == "__main__":
    main()
<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Classroom;
use App\Models\Department;
use App\Models\Lecture;
use App\Models\Stage;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;

class LectureController extends Controller
{
    /**
     * عرض سجل المحاضرات والجلسات النشطة (مع العزل حسب الصلاحية والقسم والمواد)
     */
    public function index(Request $request)
    {
        $user = auth()->user();

        $baseQuery = $this->scopeLecturesForUser(Lecture::query(), $user);

        $query = (clone $baseQuery)
            ->with(['subject', 'department', 'stage', 'classroom'])
            ->withCount([
                'attendances as total_students',
                'attendances as present_count' => function ($q) {
                    $q->whereIn('status', ['present', 'late']);
                },
                'attendances as absent_count' => function ($q) {
                    $q->where('status', 'absent');
                },
            ]);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($user->isAdmin() && $request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }

        if ($request->filled('stage_id')) {
            $query->where('stage_id', $request->stage_id);
        }

        $lectures = $query->latest()->paginate(10)->withQueryString();

        $departmentsQuery = Department::where('is_active', true);
        $stagesQuery = Stage::where('is_active', true)->orderBy('level');

        if (! $user->isAdmin() && $user->department_id) {
            $departmentsQuery->where('id', $user->department_id);
            $stagesQuery->where('department_id', $user->department_id);
        }

        $departments = $departmentsQuery->get();
        $stages = $stagesQuery->get();

        $stats = [
            'total' => (clone $baseQuery)->count(),
            'running' => (clone $baseQuery)->where('status', 'running')->count(),
            'completed' => (clone $baseQuery)->where('status', 'completed')->count(),
            'today' => (clone $baseQuery)->whereDate('created_at', today())->count(),
        ];

        return view('dashboard.lectures.index', compact('lectures', 'departments', 'stages', 'stats'));
    }

    /**
     * صفحة فتح أو جدولة محاضرة جديدة
     */
    public function create()
    {
        $user = auth()->user();

        $departmentsQuery = Department::where('is_active', true);
        $stagesQuery = Stage::where('is_active', true);
        $subjectsQuery = Subject::where('is_active', true);

        if (! $user->isAdmin() && $user->department_id) {
            $departmentsQuery->where('id', $user->department_id);
            $stagesQuery->where('department_id', $user->department_id);
            $subjectsQuery->where('department_id', $user->department_id);
        }

        // التدريسي يرى المواد المسندة إليه فقط عند إنشاء محاضرة
        if ($user->isTeacher() && ! $user->isCoordinator() && ! $user->isAdmin()) {
            $subjectsQuery->whereIn('id', $user->subjects()->pluck('subjects.id'));
        }

        $departments = $departmentsQuery->get();
        $stages = $stagesQuery->orderBy('level')->get();
        $subjects = $subjectsQuery->get();
        $classrooms = Classroom::where('is_active', true)->get();

        return view('dashboard.lectures.create', compact('departments', 'stages', 'subjects', 'classrooms'));
    }

    /**
     * حفظ المحاضرة وتجهيز كشف الطلاب التلقائي
     */
    public function store(Request $request)
    {
        $user = auth()->user();

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'department_id' => 'required|exists:departments,id',
            'stage_id' => 'required|exists:stages,id',
            'subject_id' => 'required|exists:subjects,id',
            'classroom_id' => 'required|exists:classrooms,id',
            'teacher_name' => 'nullable|string|max:255',
            'grace_period_minutes' => 'required|integer|min:1|max:120',
            'start_now' => 'nullable|boolean',
        ]);

        // فرض القسم إجبارياً لغير مدير النظام لمنع التلاعب بالطلب
        $departmentId = $user->isAdmin()
            ? (int) $validated['department_id']
            : (int) $user->department_id;

        if (! $user->isAdmin()) {
            $subjectBelongsToDept = Subject::where('id', $validated['subject_id'])
                ->where('department_id', $departmentId)
                ->exists();

            if (! $subjectBelongsToDept) {
                return back()->withInput()->withErrors([
                    'subject_id' => 'المادة المختارة لا تنتمي إلى قسمك.',
                ]);
            }

            if ($user->isTeacher() && ! $user->isCoordinator()) {
                $teachesSubject = $user->subjects()
                    ->where('subjects.id', $validated['subject_id'])
                    ->exists();

                if (! $teachesSubject) {
                    return back()->withInput()->withErrors([
                        'subject_id' => 'لا يمكنك فتح محاضرة لمادة غير مسندة إليك.',
                    ]);
                }
            }
        }

        $startNow = $request->boolean('start_now');

        // إذا اختار البدء الفوري، نغلق أي محاضرة جارية في نفس القاعة أولاً
        if ($startNow) {
            Lecture::where('status', 'running')
                ->where('classroom_id', $validated['classroom_id'])
                ->update(['status' => 'completed', 'ended_at' => now()]);
        }

        $classroom = Classroom::find($validated['classroom_id']);

        $lecture = Lecture::create([
            'title' => $validated['title'],
            'department_id' => $departmentId,
            'stage_id' => $validated['stage_id'],
            'subject_id' => $validated['subject_id'],
            'classroom_id' => $validated['classroom_id'],
            'classroom' => $classroom?->name,
            'user_id' => $user->id,
            'teacher_name' => $validated['teacher_name'] ?: $user->name,
            'grace_period_minutes' => $validated['grace_period_minutes'],
            'status' => $startNow ? 'running' : 'scheduled',
            'started_at' => $startNow ? now() : null,
        ]);

        // جلب جميع طلاب هذا القسم وهذه المرحلة وتسجيلهم "غائب" مبدئياً
        $this->syncStageStudentsAttendance($lecture);

        if ($startNow) {
            $this->startAiEngineIfNotRunning();
        }

        return redirect()->route('dashboard.lectures.show', $lecture->id)
            ->with('success', 'تم فتح المحاضرة وإدراج جميع طلاب المرحلة في كشف الغياب المبدئي.');
    }

    /**
     * شاشة الجرد الحي للمحاضرة (Live Roster)
     */
    public function show(Request $request, Lecture $lecture)
    {
        $this->authorizeLectureAccess($lecture);

        // إذا كانت المحاضرة جارية حالياً، نتأكد أن محرك البايثون يعمل في الخلفية
        if ($lecture->status === 'running' && ! $request->ajax()) {
            $this->startAiEngineIfNotRunning();
        }

        $lecture->load(['subject', 'department', 'stage', 'classroom', 'attendances.student']);

        // مزامنة طلاب المرحلة الرسميين (غير الافتراضيين) ليظهر أي طالب جديد في الكشف
        $officialStudentIds = Student::where('department_id', $lecture->department_id)
            ->where('stage_id', $lecture->stage_id)
            ->where('is_default', false)
            ->pluck('id');

        foreach ($officialStudentIds as $sid) {
            Attendance::firstOrCreate([
                'lecture_id' => $lecture->id,
                'student_id' => $sid,
            ], [
                'status' => 'absent',
                'recorded_by' => 'system',
            ]);
        }

        $query = $lecture->attendances()->with('student');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('student', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('university_id', 'like', "%{$search}%");
            });
        }

        $attendances = $query->orderByRaw("CASE status WHEN 'present' THEN 1 WHEN 'late' THEN 2 WHEN 'left_early' THEN 3 WHEN 'excused' THEN 4 ELSE 5 END")
            ->get();

        $rosterStats = [
            'total' => $lecture->attendances()->count(),
            'present' => $lecture->attendances()->where('status', 'present')->count(),
            'late' => $lecture->attendances()->where('status', 'late')->count(),
            'absent' => $lecture->attendances()->where('status', 'absent')->count(),
            'excused' => $lecture->attendances()->where('status', 'excused')->count(),
            'left_early' => $lecture->attendances()->where('status', 'left_early')->count(),
        ];

        return view('dashboard.lectures.show', compact('lecture', 'attendances', 'rosterStats'));
    }

    /**
     * بدء المحاضرة وتفعيل استقبال بيانات الكاميرا
     */
    public function start(Lecture $lecture)
    {
        $this->authorizeLectureAccess($lecture);

        Lecture::where('status', 'running')
            ->where('classroom_id', $lecture->classroom_id)
            ->update(['status' => 'completed', 'ended_at' => now()]);

        $lecture->update([
            'status' => 'running',
            'started_at' => now(),
            'ended_at' => null,
        ]);

        // التأكد من إدراج أي طالب أُضيف حديثاً للمرحلة في كشف الغياب
        $this->syncStageStudentsAttendance($lecture);

        $this->startAiEngineIfNotRunning();

        return redirect()->route('dashboard.lectures.show', $lecture->id)
            ->with('success', 'بدأت المحاضرة الآن! جميع الطلاب مسجلون غياباً لحين رصدهم بالكاميرا.');
    }

    /**
     * إنهاء المحاضرة وإغلاق السجل
     */
    public function end(Lecture $lecture)
    {
        $this->authorizeLectureAccess($lecture);

        $lecture->update([
            'status' => 'completed',
            'ended_at' => now(),
        ]);

        return redirect()->route('dashboard.lectures.show', $lecture->id)
            ->with('success', 'تم إنهاء المحاضرة واعتماد سجل الحضور والغياب النهائي.');
    }

    /**
     * تعديل حالة حضور طالب يدوياً (مع دعم AJAX وقفل المحاضرة المنتهية على التدريسي)
     */
    public function updateAttendance(Request $request, Lecture $lecture, Attendance $attendance)
    {
        if (! $this->canAccessLecture(auth()->user(), $lecture)) {
            $msg = 'ليس لديك صلاحية لتعديل حضور هذه المحاضرة.';
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => $msg], 403)
                : abort(403, $msg);
        }

        if ((int) $attendance->lecture_id !== (int) $lecture->id) {
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => 'سجل الحضور لا يتبع هذه المحاضرة.'], 404)
                : abort(404);
        }

        // منع التدريسي من تعديل حضور محاضرة منتهية إلا إذا امتلك صلاحية التجاوز
        if ($lecture->status === 'completed' && ! auth()->user()->can('attendances.override_completed')) {
            $msg = 'المحاضرة منتهية ومغلقة؛ تعديل الحضور الآن متاح لمقرر القسم أو المدير فقط.';
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => $msg], 403)
                : back()->with('error', $msg);
        }

        $request->validate([
            'status' => 'required|in:present,late,absent,excused,left_early',
        ]);

        $attendance->update([
            'status' => $request->status,
            'recorded_by' => 'manual',
            'first_seen_at' => in_array($request->status, ['present', 'late'], true)
                ? ($attendance->first_seen_at ?? now())
                : $attendance->first_seen_at,
        ]);

        $studentName = $attendance->student->name ?? '';
        $message = "تم تحديث حالة الطالب ({$studentName}) يدوياً.";

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'status' => $request->status,
                'message' => $message,
                'counts' => [
                    'total' => $lecture->attendances()->count(),
                    'present' => $lecture->attendances()->where('status', 'present')->count(),
                    'late' => $lecture->attendances()->where('status', 'late')->count(),
                    'absent' => $lecture->attendances()->where('status', 'absent')->count(),
                    'excused' => $lecture->attendances()->where('status', 'excused')->count(),
                    'left_early' => $lecture->attendances()->where('status', 'left_early')->count(),
                ],
            ]);
        }

        return redirect()->back()->with('success', $message);
    }

    /**
     * حذف المحاضرة (مع حماية الصلاحيات ومنع حذف محاضرة جارية)
     */
    public function destroy(Request $request, $lecture)
    {
        try {
            $model = $lecture instanceof Lecture
                ? $lecture
                : Lecture::find($lecture);

            if (! $model) {
                $msg = 'المحاضرة غير موجودة أو تم حذفها مسبقاً.';
                return $request->expectsJson()
                    ? response()->json(['success' => false, 'message' => $msg], 404)
                    : back()->with('error', $msg);
            }

            if (! $this->canAccessLecture(auth()->user(), $model)) {
                $msg = 'ليس لديك صلاحية لحذف هذه المحاضرة.';
                return $request->expectsJson()
                    ? response()->json(['success' => false, 'message' => $msg], 403)
                    : back()->with('error', $msg);
            }

            // حماية: منع حذف محاضرة جارية حالياً أثناء عمل محرك الذكاء الاصطناعي
            $isRunning = ($model->status ?? null) === 'running' || (bool) ($model->is_active ?? false);
            if ($isRunning) {
                $msg = 'لا يمكن حذف محاضرة جارية حالياً. يرجى إنهاء المحاضرة أولاً ثم حذفها.';
                return $request->expectsJson()
                    ? response()->json(['success' => false, 'message' => $msg], 422)
                    : back()->with('error', $msg);
            }

            $lectureId = $model->id;
            $lectureTitle = $model->title ?? $model->subject_name ?? "محاضرة #{$lectureId}";

            DB::transaction(function () use ($model, $lectureId) {
                if (method_exists($model, 'attendances')) {
                    $model->attendances()->delete();
                } else {
                    DB::table('attendances')->where('lecture_id', $lectureId)->delete();
                }

                $model->delete();
            });

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => "تم حذف «{$lectureTitle}» وسجلات حضورها بنجاح.",
                    'deleted_id' => (int) $lectureId,
                ]);
            }

            return back()->with('success', "تم حذف «{$lectureTitle}» بنجاح.");
        } catch (\Throwable $e) {
            $debugMsg = config('app.debug')
                ? 'خطأ: ' . $e->getMessage()
                : 'تعذر حذف المحاضرة، حاول مجدداً.';

            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => $debugMsg], 500)
                : back()->with('error', $debugMsg);
        }
    }

    /**
     * التحديثات الحية لكشف الحضور (JSON)
     */
    public function liveUpdates(Lecture $lecture)
    {
        $this->authorizeLectureAccess($lecture);

        $attendances = $lecture->attendances()
            ->with('student:id,name,university_id')
            ->get()
            ->map(function ($att) {
                $entryTime = $att->first_seen_at
                    ? Carbon::parse($att->first_seen_at)->format('h:i A')
                    : '-';

                $durationText = '-';
                if ($att->first_seen_at && $att->last_seen_at) {
                    $mins = max(1, Carbon::parse($att->first_seen_at)->diffInMinutes(Carbon::parse($att->last_seen_at)));
                    $durationText = $mins . ' دقيقة';
                } elseif ($att->first_seen_at) {
                    $durationText = 'أقل من دقيقة';
                }

                return [
                    'id' => $att->id,
                    'student_id' => $att->student_id,
                    'name' => $att->student?->name ?? 'غير معروف',
                    'university_id' => $att->student?->university_id ?? '-',
                    'status' => $att->status,
                    'entry_time' => $entryTime,
                    'duration' => $durationText,
                ];
            });

        return response()->json([
            'lecture_status' => $lecture->status,
            'counts' => [
                'present' => $attendances->where('status', 'present')->count(),
                'late' => $attendances->where('status', 'late')->count(),
                'absent' => $attendances->where('status', 'absent')->count(),
                'excused' => $attendances->where('status', 'excused')->count(),
                'left_early' => $attendances->where('status', 'left_early')->count(),
                'total' => $attendances->count(),
            ],
            'attendances' => $attendances,
        ]);
    }

    /**
     * فحص حالة البث ومحرك الذكاء الاصطناعي
     */
    public function streamStatus()
    {
        $runningLecture = Lecture::where('status', 'running')->latest('id')->first();

        if (! $runningLecture) {
            return response()->json([
                'lecture_running' => false,
                'status' => 'idle',
                'alert' => false,
                'severity' => 'none',
                'title' => '',
                'message' => '',
                'down_seconds' => 0,
            ]);
        }

        try {
            $response = Http::connectTimeout(2)
                ->timeout(4)
                ->get('http://127.0.0.1:8765/diagnostics.json');

            if (! $response->successful()) {
                return response()->json([
                    'lecture_running' => true,
                    'status' => 'engine_error',
                    'alert' => true,
                    'severity' => 'danger',
                    'title' => 'خادم البث لا يستجيب بشكل سليم',
                    'message' => 'استجاب محرك الذكاء الاصطناعي برمز خطأ (' . $response->status() . ').',
                    'down_seconds' => 0,
                ]);
            }

            $data = $response->json();
            $state = is_array($data['state'] ?? null) ? $data['state'] : [];

            $hasOnlineKey = array_key_exists('camera_online', $state);
            $cameraOnline = $hasOnlineKey
                ? (bool) $state['camera_online']
                : ((int) ($state['scan_count'] ?? 0) > 0 || (float) ($state['fps'] ?? 0) > 0);

            $cameraError = (string) ($state['camera_error'] ?? '');
            $downSec = (int) ($state['camera_down_sec'] ?? 0);
            $hasFrameAge = array_key_exists('seconds_since_last_frame', $state);
            $sinceLastFrame = $hasFrameAge ? (int) $state['seconds_since_last_frame'] : 0;
            $galleryOk = array_key_exists('gallery_ok', $state) ? (bool) $state['gallery_ok'] : true;

            // 1. انقطاع الكاميرا فعلياً
            if (! $cameraOnline) {
                return response()->json([
                    'lecture_running' => true,
                    'status' => 'camera_offline',
                    'alert' => true,
                    'severity' => 'danger',
                    'title' => 'توقف بث الكاميرا أثناء المحاضرة!',
                    'message' => 'انقطع الاتصال بالكاميرا. تحقق من شحن الهاتف أو الواي فاي أو تطبيق IP Webcam.',
                    'technical_error' => $cameraError ?: 'camera_online=false',
                    'down_seconds' => max($downSec, $sinceLastFrame),
                    'camera_source' => $state['camera_source'] ?? '',
                ]);
            }

            // 2. تجمّد اللقطات لأكثر من 25 ثانية
            if ($hasFrameAge && $sinceLastFrame >= 25) {
                return response()->json([
                    'lecture_running' => true,
                    'status' => 'stream_frozen',
                    'alert' => true,
                    'severity' => 'warning',
                    'title' => 'تجمّد بث الكاميرا!',
                    'message' => "لم تُستلم أي لقطة جديدة منذ {$sinceLastFrame} ثانية.",
                    'technical_error' => $cameraError,
                    'down_seconds' => $sinceLastFrame,
                    'camera_source' => $state['camera_source'] ?? '',
                ]);
            }

            // 3. قفل مؤقت في SQLite
            if (! $galleryOk) {
                return response()->json([
                    'lecture_running' => true,
                    'status' => 'db_locked',
                    'alert' => true,
                    'severity' => 'warning',
                    'title' => 'تأخر مزامنة قاعدة البيانات',
                    'message' => 'البث يعمل، لكن التسجيل التلقائي موقوف مؤقتاً لحين فك قفل القاعدة.',
                    'down_seconds' => 0,
                ]);
            }

            return response()->json([
                'lecture_running' => true,
                'status' => 'online',
                'alert' => false,
                'severity' => 'success',
                'title' => 'البث متصل ويعمل بنجاح',
                'message' => '',
                'down_seconds' => 0,
                'resolution' => $state['resolution'] ?? '',
                'last_scan_time' => $state['last_scan_time'] ?? '',
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'lecture_running' => true,
                'status' => 'engine_offline',
                'alert' => true,
                'severity' => 'danger',
                'title' => 'توقف محرك الذكاء الاصطناعي بالكامل!',
                'message' => 'تعذر الوصول إلى خادم البايثون على المنفذ 8765.',
                'technical_error' => $e->getMessage(),
                'down_seconds' => 0,
            ]);
        }
    }

    /**
     * إنهاء جميع عمليات بايثون المعلّقة
     */
    public function killPythonProcesses()
    {
        if (PHP_OS_FAMILY === 'Windows') {
            $resPython = Process::run('taskkill /F /IM python.exe /T');
            $resPythonW = Process::run('taskkill /F /IM pythonw.exe /T');

            if ($resPython->successful() || $resPythonW->successful()) {
                return back()->with('success', 'تم إنهاء جميع عمليات بايثون المفتوحة بنجاح.');
            }

            if ($resPython->exitCode() === 128 && $resPythonW->exitCode() === 128) {
                return back()->with('info', 'لا توجد عمليات بايثون تعمل حالياً.');
            }

            return back()->with('error', 'تعذر إنهاء عمليات بايثون: ' . trim($resPython->errorOutput()));
        }

        $res = Process::run('pkill -9 -f python');

        return $res->successful()
            ? back()->with('success', 'تم إنهاء جميع عمليات بايثون المفتوحة بنجاح.')
            : back()->with('info', 'لا توجد عمليات بايثون تعمل حالياً.');
    }

    // =========================================================================
    // دوال مساعدة للعزل البرمجي ومزامنة الطلاب وتشغيل المحرك
    // =========================================================================

    /**
     * تقييد استعلام المحاضرات حسب دور المستخدم (مدير / مقرر قسم / تدريسي)
     */
    protected function scopeLecturesForUser($query, User $user)
    {
        if ($user->isAdmin()) {
            return $query;
        }

        if ($user->department_id) {
            $query->where('department_id', $user->department_id);
        }

        if ($user->isTeacher() && ! $user->isCoordinator()) {
            $subjectIds = $user->subjects()->pluck('subjects.id');
            $query->where(function ($q) use ($user, $subjectIds) {
                $q->where('user_id', $user->id)
                    ->orWhereIn('subject_id', $subjectIds);
            });
        }

        return $query;
    }

    /**
     * فحص هل يحق للمستخدم الوصول إلى محاضرة محددة
     */
    protected function canAccessLecture(User $user, Lecture $lecture): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ((int) $lecture->department_id !== (int) $user->department_id) {
            return false;
        }

        if ($user->isTeacher() && ! $user->isCoordinator()) {
            $ownsLecture = (int) $lecture->user_id === (int) $user->id;
            $teachesSubject = $user->subjects()->where('subjects.id', $lecture->subject_id)->exists();

            return $ownsLecture || $teachesSubject;
        }

        return true;
    }

    /**
     * إيقاف الطلب بـ 403 عند محاولة الوصول لمحاضرة غير مصرح بها
     */
    protected function authorizeLectureAccess(Lecture $lecture): void
    {
        if (! $this->canAccessLecture(auth()->user(), $lecture)) {
            abort(403, 'ليس لديك صلاحية للوصول إلى هذه المحاضرة.');
        }
    }

    /**
     * جلب جميع طلاب القسم والمرحلة المحددة وتسجيلهم بحالة 'absent' بشكل افتراضي
     */
    protected function syncStageStudentsAttendance(Lecture $lecture): void
    {
        $students = Student::where('department_id', $lecture->department_id)
            ->where('stage_id', $lecture->stage_id)
            ->pluck('id');

        $now = now();
        foreach ($students as $studentId) {
            Attendance::firstOrCreate(
                [
                    'lecture_id' => $lecture->id,
                    'student_id' => $studentId,
                ],
                [
                    'status' => 'absent',
                    'recorded_by' => 'system',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }
    }

    /**
     * تشغيل محرك الذكاء الاصطناعي في الخلفية إذا لم يكن يعمل على المنفذ 8765
     */
    protected function startAiEngineIfNotRunning(): void
    {
        $connection = @fsockopen('127.0.0.1', 8765, $errno, $errstr, 0.3);
        if (is_resource($connection)) {
            fclose($connection);

            return;
        }

        $pythonExe = 'C:\Users\LENOVO\AppData\Local\Programs\Python\Python314\python.exe';
        if (! file_exists($pythonExe)) {
            $pythonExe = 'python';
        }

        $workDir = base_path('ai_engine');
        $logPath = storage_path('logs/ai_engine.log');

        $cmd = sprintf(
            'cd /d "%s" && start /B "" "%s" main.py > "%s" 2>&1',
            $workDir,
            $pythonExe,
            $logPath
        );

        pclose(popen($cmd, 'r'));
    }
}
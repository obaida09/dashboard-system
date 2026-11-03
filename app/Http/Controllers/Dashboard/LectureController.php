<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Department;
use App\Models\Lecture;
use App\Models\Stage;
use App\Models\Student;
use App\Models\Subject;
use Illuminate\Http\Request;

class LectureController extends Controller
{
    /**
     * عرض سجل المحاضرات والجلسات النشطة
     */
    public function index(Request $request)
    {
        $query = Lecture::with(['subject', 'department', 'stage'])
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

        if ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }

        if ($request->filled('stage_id')) {
            $query->where('stage_id', $request->stage_id);
        }

        $lectures = $query->latest()->paginate(10)->withQueryString();
        $departments = Department::where('is_active', true)->get();
        $stages = Stage::where('is_active', true)->orderBy('level')->get();

        $stats = [
            'total' => Lecture::count(),
            'running' => Lecture::where('status', 'running')->count(),
            'completed' => Lecture::where('status', 'completed')->count(),
            'today' => Lecture::whereDate('created_at', today())->count(),
        ];

        return view('dashboard.lectures.index', compact('lectures', 'departments', 'stages', 'stats'));
    }

    /**
     * صفحة فتح أو جدولة محاضرة جديدة
     */
    public function create()
    {
        $subjects = Subject::with(['department', 'stage'])->where('is_active', true)->get();

        return view('dashboard.lectures.create', compact('subjects'));
    }

    /**
     * حفظ المحاضرة وتجهيز كشف الطلاب التلقائي
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'subject_id' => 'required|exists:subjects,id',
            'title' => 'nullable|string|max:255',
            'classroom_id' => 'required|string|max:100|exists:classrooms,id',
            'study_type' => 'required|in:morning,evening',
            'grace_period_minutes' => 'required|integer|min:0|max:60',
            'start_now' => 'nullable|boolean',
            'notes' => 'nullable|string|max:1000',
        ]);

        $subject = Subject::findOrFail($validated['subject_id']);

        $startNow = $request->has('start_now');

        // إذا اختار "بدء المحاضرة الآن"، نوقف أي محاضرة أخرى مفتوحة في نفس القاعة منعاً للتداخل
        if ($startNow) {
            Lecture::where('status', 'running')
                ->where('classroom_id', $validated['classroom_id'])
                ->update(['status' => 'completed', 'ended_at' => now()]);
        }

        $lecture = Lecture::create([
            'title' => $validated['title'] ?: 'محاضرة '.$subject->name,
            'subject_id' => $subject->id,
            'department_id' => $subject->department_id,
            'stage_id' => $subject->stage_id,
            'teacher_name' => $subject->teacher_name,
            'classroom_id' => $validated['classroom_id'],
            'study_type' => $validated['study_type'],
            'grace_period_minutes' => $validated['grace_period_minutes'],
            'status' => $startNow ? 'running' : 'scheduled',
            'started_at' => $startNow ? now() : null,
            'notes' => 'nullable|string|max:1000', // جعله اختياري تماماً
        ]);

        // جلب جميع طلاب نفس القسم والمرحلة وإدراجهم في الكشف مبدئياً كـ "غائب"
        $students = Student::where('department_id', $subject->department_id)
            ->where('stage_id', $subject->stage_id)
            ->where('study_type', $validated['study_type'])
            ->get();

        foreach ($students as $student) {
            Attendance::firstOrCreate([
                'lecture_id' => $lecture->id,
                'student_id' => $student->id,
            ], [
                'status' => 'absent',
                'recorded_by' => 'system',
            ]);
        }
        // بعد إنشاء المحاضرة وتسجيل الكشف المبدئي للطلاب في دالة store:
        if ($startNow) {
            $this->startAiEngineIfNotRunning(); // <-- استدعاء المحرك هنا عند البدء الفوري
        }

        return redirect()->route('dashboard.lectures.show', $lecture->id)
            ->with('success', $startNow ? 'تم بدء المحاضرة وتشغيل كاميرا الذكاء الاصطناعي!' : 'تم جدولة المحاضرة بنجاح.');
    }

    /**
     * شاشة الجرد الحي للمحاضرة (Live Roster)
     */
    public function show(Request $request, Lecture $lecture)
    {
        // إذا كانت المحاضرة جارية حالياً، نتأكد أن محرك البايثون يعمل في الخلفية
        if ($lecture->status === 'running') {
            $this->startAiEngineIfNotRunning();
        }

        $lecture->load(['subject', 'department', 'stage', 'classroom', 'attendances.student']);

        // مزامنة أي طالب جديد التقطته الكاميرا حديثاً ليظهر في الكشف
        $newStudents = Student::where(function ($q) use ($lecture) {
            $q->where('department_id', $lecture->department_id)
                ->where('stage_id', $lecture->stage_id);
        })
            ->orWhere('is_default', true)
            ->pluck('id');

        foreach ($newStudents as $sid) {
            // لا نضيف الأسماء الافتراضية إلا إذا رصدتها الكاميرا في هذه المحاضرة، أو نضيف طلاب المرحلة الرسميين
            $studentObj = Student::find($sid);
            if ($studentObj && ! $studentObj->is_default) {
                Attendance::firstOrCreate([
                    'lecture_id' => $lecture->id,
                    'student_id' => $sid,
                ], [
                    'status' => 'absent',
                    'recorded_by' => 'system',
                ]);
            }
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
        // إغلاق أي محاضرة أخرى جارية في نفس القاعة
        Lecture::where('status', 'running')
            ->where('classroom_id', $lecture->classroom_id)
            ->update(['status' => 'completed', 'ended_at' => now()]);

        $lecture->update([
            'status' => 'running',
            'started_at' => $lecture->started_at ?? now(),
            'ended_at' => null,
        ]);

        // <-- تشغيل محرك البايثون فور تحويل المحاضرة إلى جارية
        $this->startAiEngineIfNotRunning();

        return redirect()->route('dashboard.lectures.show', $lecture->id)
            ->with('success', 'بدأت المحاضرة الآن! الكاميرا تقوم برصد وتسجيل الطلاب تلقائياً.');
    }

    /**
     * إنهاء المحاضرة وإغلاق السجل
     */
    public function end(Lecture $lecture)
    {
        $lecture->update([
            'status' => 'completed',
            'ended_at' => now(),
        ]);

        return redirect()->route('dashboard.lectures.show', $lecture->id)
            ->with('success', 'تم إنهاء المحاضرة واعتماد سجل الحضور والغياب النهائي.');
    }

    /**
     * تعديل حالة حضور طالب يدوياً من قبل التدريسي أو المقرر
     */
    public function updateAttendance(Request $request, Lecture $lecture, Attendance $attendance)
    {
        $request->validate([
            'status' => 'required|in:present,late,absent,excused,left_early',
        ]);

        $attendance->update([
            'status' => $request->status,
            'recorded_by' => 'manual',
            'first_seen_at' => in_array($request->status, ['present', 'late']) ? ($attendance->first_seen_at ?? now()) : $attendance->first_seen_at,
        ]);

        return redirect()->back()->with('success', 'تم تحديث حالة الطالب ('.($attendance->student->name ?? '').') يدوياً.');
    }

    /**
     * حذف المحاضرة
     */
    public function destroy(Lecture $lecture)
    {
        $lecture->delete();

        return redirect()->route('dashboard.lectures.index')
            ->with('success', 'تم حذف المحاضرة وسجل حضورها.');
    }

    protected function startAiEngineIfNotRunning(): void
    {
        // 1. فحص هل سيرفر البث يعمل مسبقاً على المنفذ 8765؟
        $connection = @fsockopen('127.0.0.1', 8765, $errno, $errstr, 0.3);
        if (is_resource($connection)) {
            fclose($connection);
            return;
        }

        // 2. استخدام مسار بايثون الفعلي على جهازك
        $pythonExe = 'C:\Users\LENOVO\AppData\Local\Programs\Python\Python314\python.exe';
        if (!file_exists($pythonExe)) {
            $pythonExe = 'python';
        }

        $workDir = base_path('ai_engine');
        $logPath = storage_path('logs/ai_engine.log');

        // 3. تشغيل السكربت في الخلفية دون تجميد المتصفح
        $cmd = sprintf(
            'cd /d "%s" && start /B "" "%s" main.py > "%s" 2>&1',
            $workDir,
            $pythonExe,
            $logPath
        );

        pclose(popen($cmd, 'r'));
    }
}

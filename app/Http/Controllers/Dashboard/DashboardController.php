<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\Department;
use App\Models\Stage;
use App\Models\Subject;
use App\Models\Lecture;
use App\Models\Attendance;
use App\Models\FaceSample;
use App\Models\Classroom;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * 1. الصفحة الرئيسية للداشبورد (مركز الإحصائيات والقيادة)
     */
    public function index()
    {
        // إحصائيات البطاقات العلوية الكبرى
        $totalStudents = Student::count();
        $verifiedStudents = Student::where('is_default', false)->count();
        $defaultStudents = Student::where('is_default', true)->count();

        // حساب نسبة الحضور العامة
        $totalAttendances = Attendance::count();
        $presentCount = Attendance::whereIn('status', ['present', 'late'])->count();
        $attendanceRate = $totalAttendances > 0
            ? round(($presentCount / $totalAttendances) * 100, 1)
            : 0;

        $stats = [
            'total_students'    => $totalStudents,
            'verified_students' => $verifiedStudents,
            'default_students'  => $defaultStudents,
            'departments_count' => Department::where('is_active', true)->count(),
            'subjects_count'    => Subject::where('is_active', true)->count(),
            'classrooms_count'  => Classroom::where('is_active', true)->count(),
            'running_lectures'  => Lecture::where('status', 'running')->count(),
            'face_samples'      => FaceSample::count(),
            'attendance_rate'   => $attendanceRate,
        ];

        // المحاضرات الجارية في هذه اللحظة
        $runningLectures = Lecture::with(['subject', 'department', 'stage'])
            ->withCount([
                'attendances as present_count' => function ($q) {
                    $q->whereIn('status', ['present', 'late']);
                },
                'attendances as total_count'
            ])
            ->where('status', 'running')
            ->latest('started_at')
            ->get();

        // إحصائيات الأقسام العلمية وعدد الطلاب في كل قسم
        $departments = Department::withCount(['students', 'stages'])
            ->where('is_active', true)
            ->get();

        // أحدث الطلاب الملتقطين بالذكاء الاصطناعي وبانتظار تثبيت الاسم
        $pendingStudents = Student::withCount('faceSamples')
            ->where('is_default', true)
            ->latest()
            ->take(5)
            ->get();

        // آخر المحاضرات المسجلة في النظام
        $recentLectures = Lecture::with(['subject', 'department', 'stage'])
            ->withCount([
                'attendances as present_count' => function ($q) {
                    $q->whereIn('status', ['present', 'late']);
                },
                'attendances as absent_count' => function ($q) {
                    $q->where('status', 'absent');
                }
            ])
            ->latest()
            ->take(5)
            ->get();

        return view('dashboard.index', compact(
            'stats',
            'runningLectures',
            'departments',
            'pendingStudents',
            'recentLectures'
        ));
    }

    /**
     * 2. صفحة تقارير الغيابات والإنذارات الأكاديمية الآلية
     */
    public function reports(Request $request)
    {
        // تجميع عدد الغيابات لكل طالب في كل مادة دراسية
        $query = DB::table('attendances')
            ->join('lectures', 'attendances.lecture_id', '=', 'lectures.id')
            ->join('students', 'attendances.student_id', '=', 'students.id')
            ->join('subjects', 'lectures.subject_id', '=', 'subjects.id')
            ->leftJoin('departments', 'students.department_id', '=', 'departments.id')
            ->leftJoin('stages', 'students.stage_id', '=', 'stages.id')
            ->select(
                'students.id as student_id',
                'students.name as student_name',
                'students.university_id',
                'students.study_type',
                'departments.name as department_name',
                'stages.name as stage_name',
                'subjects.id as subject_id',
                'subjects.name as subject_name',
                'subjects.code as subject_code',
                DB::raw("SUM(CASE WHEN attendances.status = 'absent' THEN 1 ELSE 0 END) as absent_count"),
                DB::raw("SUM(CASE WHEN attendances.status IN ('present', 'late') THEN 1 ELSE 0 END) as present_count"),
                DB::raw("SUM(CASE WHEN attendances.status = 'late' THEN 1 ELSE 0 END) as late_count"),
                DB::raw("COUNT(attendances.id) as total_lectures")
            )
            ->groupBy(
                'students.id',
                'students.name',
                'students.university_id',
                'students.study_type',
                'departments.name',
                'stages.name',
                'subjects.id',
                'subjects.name',
                'subjects.code'
            );

        // الفلاتر البحثية
        if ($request->filled('department_id')) {
            $query->where('students.department_id', $request->department_id);
        }

        if ($request->filled('stage_id')) {
            $query->where('students.stage_id', $request->stage_id);
        }

        if ($request->filled('subject_id')) {
            $query->where('lectures.subject_id', $request->subject_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('students.name', 'like', "%{$search}%")
                  ->orWhere('students.university_id', 'like', "%{$search}%");
            });
        }

        // فلترة حسب مستوى الإنذار الأكاديمي
        if ($request->warning_level === 'initial') {
            $query->having('absent_count', '=', 2);
        } elseif ($request->warning_level === 'final') {
            $query->having('absent_count', '=', 3);
        } elseif ($request->warning_level === 'debarred') {
            $query->having('absent_count', '>=', 4);
        } else {
            // افتراضياً نعرض كل من لديه غياب واحد على الأقل (أو الكل إذا طلب ذلك)
            if (!$request->has('show_all')) {
                $query->having('absent_count', '>=', 1);
            }
        }

        $records = $query->orderByDesc('absent_count')->paginate(15)->withQueryString();

        // قوائم الفلاتر
        $departments = Department::where('is_active', true)->orderBy('name')->get();
        $stages = Stage::where('is_active', true)->orderBy('level')->get();
        $subjects = Subject::where('is_active', true)->orderBy('name')->get();

        // إحصائيات عامة للتقارير
        $reportStats = [
            'total_absences' => Attendance::where('status', 'absent')->count(),
            'total_lates'    => Attendance::where('status', 'late')->count(),
            'total_presents' => Attendance::where('status', 'present')->count(),
        ];

        return view('dashboard.reports.index', compact(
            'records',
            'departments',
            'stages',
            'subjects',
            'reportStats'
        ));
    }
}
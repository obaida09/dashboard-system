<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Stage;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class StudentController extends Controller
{
    /**
     * عرض قائمة الطلاب مع الإحصائيات والبحث والفلترة
     */
    public function index(Request $request)
    {
        $user = auth()->user();

        // جلب الطلاب مع بيانات القسم والمرحلة المرتبطتين بهم (Eager Loading لمنع بطء الاستعلام)
        $query = Student::with(['department', 'stage'])->withCount('faceSamples');

        // عزل الاستعلام بالقسم لغير المدير والفني
        if (! $this->hasGlobalStudentAccess($user)) {
            $query->where('department_id', $user->department_id);
        } elseif ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('university_id', 'like', "%{$search}%");
            });
        }

        if ($request->filter === 'default') {
            $query->where('is_default', true);
        } elseif ($request->filter === 'verified') {
            $query->where('is_default', false);
        }

        if ($request->filled('study_type')) {
            $query->where('study_type', $request->study_type);
        }

        $students = $query->latest()->paginate(12)->withQueryString();

        $stats = [
            'total' => Student::count(),
            'default' => Student::where('is_default', true)->count(),
            'verified' => Student::where('is_default', false)->count(),
        ];

        return view('dashboard.students.index', compact('students', 'stats'));
    }

    /**
     * صفحة إضافة طالب يدوياً
     */
    public function create()
    {
        $user = auth()->user();

        $departments = $this->hasGlobalStudentAccess($user)
            ? Department::where('is_active', true)->get()
            : Department::where('id', $user->department_id)->get();

        $stages = $this->hasGlobalStudentAccess($user)
            ? Stage::where('is_active', true)->orderBy('level')->get()
            : Stage::where('department_id', $user->department_id)->orderBy('level')->get();

        return view('dashboard.students.create', compact('departments', 'stages'));
    }

    /**
     * عرض ملف الطالب الشامل مع كافة عينات بصمات الوجوه الخاصة به
     */
    public function show(Student $student)
    {
        // جلب علاقات الطالب (القسم، المرحلة، وبصمات الوجوه مرتبة بالأحدث)
        $student->load(['department', 'stage', 'faceSamples' => function ($q) {
            $q->latest('created_at');
        }]);

        // إحصائيات العينات حسب مستوى المسافة للطالب
        $sampleStats = [
            'total' => $student->faceSamples->count(),
            'near' => $student->faceSamples->where('level', 'near')->count(),
            'medium' => $student->faceSamples->where('level', 'medium')->count(),
            'far' => $student->faceSamples->where('level', 'far')->count(),
        ];

        return view('dashboard.students.show', compact('student', 'sampleStats'));
    }

    /**
     * حفظ الطالب الجديد في قاعدة البيانات
     */
    public function store(Request $request)
    {
        $user = auth()->user();
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'university_id' => 'nullable|string|max:50|unique:students,university_id',
            'department_id' => 'nullable|integer',
            'study_type' => 'required|in:morning,evening',
            'stage_id' => [
                'required',
                'exists:stages,id',
                function ($attribute, $value, $fail) use ($request) {
                    if ($request->filled('department_id') && $value) {
                        $stage = Stage::find($value);
                        // نتأكد أن المرحلة إما عامة أو تتبع نفس القسم المختار حصراً
                        if ($stage && $stage->department_id && $stage->department_id != $request->department_id) {
                            $fail('المرحلة الدراسية المختارة لا تنتمي إلى القسم العلمي المحدد.');
                        }
                    }
                },
            ],
        ]);

        // بما أن الإضافة يدوية من المقرر، فالحالة تكون مثبتة رسمياً (is_default = false)
        $validated['is_default'] = false;

        // فرض القسم إجبارياً لغير المدير
        $departmentId = $user->isAdmin()
            ? (int) $validated['department_id']
            : (int) $user->department_id;

        // التأكد أن المرحلة المختارة تتبع فعلاً نفس القسم
        $stageValid = Stage::where('id', $validated['stage_id'])
            ->where('department_id', $departmentId)
            ->exists();

        if (! $stageValid) {
            return back()->withInput()->withErrors(['stage_id' => 'المرحلة المختارة لا تتبع هذا القسم.']);
        }

        $validated['department_id'] = $departmentId;
        Student::create($validated);

        return redirect()->route('dashboard.students.show', $student->id)
            ->with('success', 'تمت إضافة الطالب إلى النظام بنجاح.');
    }

    /**
     * صفحة تعديل بيانات الطالب وتثبيت اسمه
     */
    public function edit(Student $student)
    {
        $this->authorizeStudentAccess($student);
        // جلب الأقسام الفعّالة لتعديل قسم الطالب
        $departments = Department::where('is_active', true)->orderBy('name')->get();
        $stages = Stage::where('is_active', true)->orderBy('level')->get();
        // جلب بيانات الطالب مع عينات بصمات الوجوه الخاصة به
        $student->load('faceSamples');

        return view('dashboard.students.edit', compact('student', 'departments', 'stages'));
    }

    /**
     * تحديث بيانات الطالب
     */
    public function update(Request $request, Student $student)
    {
        $this->authorizeStudentAccess($student);
        $user = auth()->user();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'university_id' => 'nullable|string|max:50|unique:students,university_id,'.$student->id,
            'department_id' => 'required|integer',
            'study_type' => 'required|in:morning,evening',
            'stage_id' => [
                'required',
                'exists:stages,id',
                function ($attribute, $value, $fail) use ($request) {
                    if ($request->filled('department_id') && $value) {
                        $stage = Stage::find($value);
                        // نتأكد أن المرحلة إما عامة أو تتبع نفس القسم المختار حصراً
                        if ($stage && $stage->department_id && $stage->department_id != $request->department_id) {
                            $fail('المرحلة الدراسية المختارة لا تنتمي إلى القسم العلمي المحدد.');
                        }
                    }
                },
            ],
        ]);

        // عند تعديل الطالب وحفظه، يتحول تلقائياً من اسم افتراضي إلى طالب معتمد
        $validated['is_default'] = $request->has('keep_default') ? true : false;

        if (! $this->hasGlobalStudentAccess($user)) {
            $validated['department_id'] = $user->department_id;

            $stageValid = Stage::where('id', $validated['stage_id'])
                ->where('department_id', $user->department_id)
                ->exists();

            if (! $stageValid) {
                return back()->withInput()->withErrors(['stage_id' => 'المرحلة المختارة لا تتبع قسمك.']);
            }
        }
        $student->update($validated);

        return redirect()->route('dashboard.students.show', $student->id)
            ->with('success', 'تم تحديث بيانات الطالب.');
    }

    /**
     * حذف الطالب من النظام
     */
    public function destroy(Request $request, Student $student)
    {

        if (! $this->canAccessStudent(auth()->user(), $student)) {
            $msg = 'ليس لديك صلاحية لحذف طالب من قسم آخر.';

            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => $msg], 403)
                : back()->with('error', $msg);
        }

        $studentId = $student->id;
        $studentName = $student->name;

        try {
            DB::transaction(function () use ($student) {
                // حذف عينات الوجه وسجلات الحضور المرتبطة قبل حذف الطالب (في حال عدم وجود ON DELETE CASCADE)
                if (method_exists($student, 'faceSamples')) {
                    $student->faceSamples()->delete();
                } else {
                    DB::table('face_samples')->where('student_id', $student->id)->delete();
                }

                if (method_exists($student, 'attendances')) {
                    $student->attendances()->delete();
                }

                $student->delete();
            });

            // حذف مجلد صور الطالب من القرص بعد نجاح الحذف من القاعدة
            $faceDir = public_path("faces/{$studentId}");
            if (File::isDirectory($faceDir)) {
                File::deleteDirectory($faceDir);
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => "تم حذف الطالب «{$studentName}» وجميع بصماته بنجاح.",
                    'deleted_id' => $studentId,
                ]);
            }

            return back()->with('success', "تم حذف الطالب «{$studentName}» بنجاح.");
        } catch (\Throwable $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'تعذر حذف الطالب لوجود سجلات مرتبطة به أو قفل مؤقت في قاعدة البيانات.',
                ], 422);
            }

            return back()->with('error', 'تعذر حذف الطالب.');
        }
    }

    protected function hasGlobalStudentAccess($user): bool
    {
        return $user->isAdmin() || $user->isOperator();
    }

    protected function canAccessStudent($user, Student $student): bool
    {
        if ($this->hasGlobalStudentAccess($user)) {
            return true;
        }

        return (int) $student->department_id === (int) $user->department_id;
    }

    protected function authorizeStudentAccess(Student $student): void
    {
        if (! $this->canAccessStudent(auth()->user(), $student)) {
            abort(403, 'هذا الطالب ينتمي إلى قسم آخر ولا تملك صلاحية الوصول إليه.');
        }
    }
}

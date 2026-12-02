<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Lecture;
use App\Models\Stage;
use App\Models\Student;
use App\Models\Subject;
use Illuminate\Http\Request;

class DepartmentController extends Controller
{
    /**
     * عرض جميع الأقسام مع إحصائية عدد الطلاب في كل قسم
     */
    public function index(Request $request)
    {
        $query = Department::withCount('students');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('head_of_department', 'like', "%{$search}%");
            });
        }

        $departments = $query->latest()->paginate(10)->withQueryString();

        $stats = [
            'total' => Department::count(),
            'active' => Department::where('is_active', true)->count(),
            'inactive' => Department::where('is_active', false)->count(),
        ];

        return view('dashboard.departments.index', compact('departments', 'stats'));
    }

    /**
     * عرض تفاصيل القسم العلمي مع قائمة وإحصائيات الطلاب التابعين له
     */
    public function show(Request $request, Department $department)
    {
        $query = $department->students()->with('stage');

        // 1. البحث داخل طلاب هذا القسم بالاسم أو الرقم الجامعي
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('university_id', 'like', "%{$search}%");
            });
        }

        // 2. فلترة حسب المرحلة الدراسية داخل القسم
        if ($request->filled('stage_id')) {
            $query->where('stage_id', $request->stage_id);
        }

        // 3. فلترة حسب نوع الدراسة (صباحي / مسائي)
        if ($request->filled('study_type')) {
            $query->where('study_type', $request->study_type);
        }

        $students = $query->latest()->paginate(10)->withQueryString();

        // إحصائيات خاصة بطلاب هذا القسم فقط
        $deptStats = [
            'total' => $department->students()->count(),
            'verified' => $department->students()->where('is_default', false)->count(),
            'default' => $department->students()->where('is_default', true)->count(),
            'morning' => $department->students()->where('study_type', 'morning')->count(),
            'evening' => $department->students()->where('study_type', 'evening')->count(),
        ];

        return view('dashboard.departments.show', compact('department', 'students', 'deptStats'));
    }

    /**
     * صفحة إضافة قسم جديد
     */
    public function create()
    {
        return view('dashboard.departments.create');
    }

    /**
     * حفظ القسم الجديد في قاعدة البيانات
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50|unique:departments,code',
            'head_of_department' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:1000',
            'is_active' => 'nullable|boolean',
        ]);

        $validated['is_active'] = $request->has('is_active');

        Department::create($validated);

        return redirect()->route('dashboard.departments.index')
            ->with('success', 'تمت إضافة القسم العلمي بنجاح.');
    }

    /**
     * صفحة تعديل القسم
     */
    public function edit(Department $department)
    {
        return view('dashboard.departments.edit', compact('department'));
    }

    /**
     * تحديث بيانات القسم
     */
    public function update(Request $request, Department $department)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50|unique:departments,code,'.$department->id,
            'head_of_department' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:1000',
        ]);

        $validated['is_active'] = $request->has('is_active');

        $department->update($validated);

        return redirect()->route('dashboard.departments.index')
            ->with('success', 'تم تحديث بيانات القسم العلمي بنجاح.');
    }

    /**
     * حذف القسم العلمي
     */
    public function destroy(Request $request, $department)
    {
        try {
            $model = $department instanceof Department
                ? $department
                : Department::find($department);

            if (! $model) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'القسم غير موجود أو تم حذفه مسبقاً.',
                    ], 404);
                }

                return back()->with('error', 'القسم غير موجود.');
            }

            // فحص الارتباطات قبل السماح بالحذف
            $stagesCount = Stage::where('department_id', $model->id)->count();
            $studentsCount = Student::where('department_id', $model->id)->count();
            $subjectsCount = Subject::where('department_id', $model->id)->count();
            $lecturesCount = Lecture::where('department_id', $model->id)->count();

            if ($stagesCount > 0 || $studentsCount > 0 || $subjectsCount > 0 || $lecturesCount > 0) {
                $reasons = [];
                if ($studentsCount > 0) {
                    $reasons[] = "{$studentsCount} طالب";
                }
                if ($stagesCount > 0) {
                    $reasons[] = "{$stagesCount} مرحلة";
                }
                if ($subjectsCount > 0) {
                    $reasons[] = "{$subjectsCount} مادة";
                }
                if ($lecturesCount > 0) {
                    $reasons[] = "{$lecturesCount} محاضرة";
                }

                $msg = "لا يمكن حذف قسم «{$model->name}» لارتباطه بـ: ".implode('، ', $reasons).'.';

                if ($request->expectsJson()) {
                    return response()->json(['success' => false, 'message' => $msg], 422);
                }

                return back()->with('error', $msg);
            }

            $name = $model->name;
            $id = $model->id;
            $model->delete();

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => "تم حذف قسم «{$name}» بنجاح.",
                    'deleted_id' => (int) $id,
                ]);
            }

            return back()->with('success', "تم حذف قسم «{$name}» بنجاح.");
        } catch (\Throwable $e) {
            $debugMsg = config('app.debug')
                ? 'خطأ: '.$e->getMessage()
                : 'تعذر حذف القسم، حاول مجدداً.';

            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $debugMsg], 500);
            }

            return back()->with('error', $debugMsg);
        }
    }
}

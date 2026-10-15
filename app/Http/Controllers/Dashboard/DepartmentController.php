<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Department;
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
            'total'    => Department::count(),
            'active'   => Department::where('is_active', true)->count(),
            'inactive' => Department::where('is_active', false)->count(),
        ];

        return view('dashboard.departments.index', compact('departments', 'stats'));
    }

    /**
     * عرض تفاصيل القسم العلمي مع قائمة وإحصائيات الطلاب التابعين له
     */
    public function show(Request $request, Department $department)
    {
        $query = $department->students();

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
            'total'    => $department->students()->count(),
            'verified' => $department->students()->where('is_default', false)->count(),
            'default'  => $department->students()->where('is_default', true)->count(),
            'morning'  => $department->students()->where('study_type', 'morning')->count(),
            'evening'  => $department->students()->where('study_type', 'evening')->count(),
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
            'name'               => 'required|string|max:255',
            'code'               => 'nullable|string|max:50|unique:departments,code',
            'head_of_department' => 'nullable|string|max:255',
            'description'        => 'nullable|string|max:1000',
            'is_active'          => 'nullable|boolean',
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
            'name'               => 'required|string|max:255',
            'code'               => 'nullable|string|max:50|unique:departments,code,' . $department->id,
            'head_of_department' => 'nullable|string|max:255',
            'description'        => 'nullable|string|max:1000',
        ]);

        $validated['is_active'] = $request->has('is_active');

        $department->update($validated);

        return redirect()->route('dashboard.departments.index')
            ->with('success', 'تم تحديث بيانات القسم العلمي بنجاح.');
    }

    /**
     * حذف القسم العلمي
     */
    public function destroy(Department $department)
    {
        // منع حذف القسم إذا كان بداخله طلاب مسجلين لحماية البيانات
        if ($department->students()->count() > 0) {
            return redirect()->route('dashboard.departments.index')
                ->withErrors(['لا يمكن حذف هذا القسم لوجود طلاب مسجلين فيه حالياً. قم بنقل الطلاب أولاً.']);
        }

        $department->delete();

        return redirect()->route('dashboard.departments.index')
            ->with('success', 'تم حذف القسم العلمي بنجاح.');
    }
}
<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Stage;
use App\Models\Department;
use Illuminate\Http\Request;

class StageController extends Controller
{
    /**
     * عرض جميع المراحل الدراسية مع عدد الطلاب في كل مرحلة
     */
    public function index(Request $request)
    {
        $query = Stage::with('department')->withCount('students');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('group_name', 'like', "%{$search}%");
            });
        }

        if ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }

        if ($request->filled('level')) {
            $query->where('level', $request->level);
        }

        $stages = $query->orderBy('level')->latest()->paginate(10)->withQueryString();
        $departments = Department::where('is_active', true)->orderBy('name')->get();

        $stats = [
            'total'    => Stage::count(),
            'active'   => Stage::where('is_active', true)->count(),
            'students' => \App\Models\Student::whereNotNull('stage_id')->count(),
        ];

        return view('dashboard.stages.index', compact('stages', 'departments', 'stats'));
    }

    /**
     * صفحة إنشاء مرحلة جديدة
     */
    public function create()
    {
        $departments = Department::where('is_active', true)->orderBy('name')->get();
        return view('dashboard.stages.create', compact('departments'));
    }

    /**
     * حفظ المرحلة في قاعدة البيانات
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'          => 'required|string|max:255',
            'level'         => 'required|integer|min:1|max:6',
            'group_name'    => 'nullable|string|max:100',
            'department_id' => 'nullable|exists:departments,id',
            'academic_year' => 'nullable|string|max:50',
        ]);

        $validated['is_active'] = $request->has('is_active');

        Stage::create($validated);

        return redirect()->route('dashboard.stages.index')
            ->with('success', 'تمت إضافة المرحلة الدراسية بنجاح.');
    }

    /**
     * عرض تفاصيل المرحلة مع قائمة الطلاب المسجلين فيها
     */
    public function show(Request $request, Stage $stage)
    {
        $stage->load('department');

        $query = $stage->students()->with('department');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('university_id', 'like', "%{$search}%");
            });
        }

        if ($request->filled('study_type')) {
            $query->where('study_type', $request->study_type);
        }

        $students = $query->latest()->paginate(10)->withQueryString();

        $stageStats = [
            'total'    => $stage->students()->count(),
            'verified' => $stage->students()->where('is_default', false)->count(),
            'default'  => $stage->students()->where('is_default', true)->count(),
        ];

        return view('dashboard.stages.show', compact('stage', 'students', 'stageStats'));
    }

    /**
     * صفحة تعديل المرحلة
     */
    public function edit(Stage $stage)
    {
        $departments = Department::where('is_active', true)->orderBy('name')->get();
        return view('dashboard.stages.edit', compact('stage', 'departments'));
    }

    /**
     * تحديث بيانات المرحلة
     */
    public function update(Request $request, Stage $stage)
    {
        $validated = $request->validate([
            'name'          => 'required|string|max:255',
            'level'         => 'required|integer|min:1|max:6',
            'group_name'    => 'nullable|string|max:100',
            'department_id' => 'nullable|exists:departments,id',
            'academic_year' => 'nullable|string|max:50',
        ]);

        $validated['is_active'] = $request->has('is_active');

        $stage->update($validated);

        return redirect()->route('dashboard.stages.index')
            ->with('success', 'تم تحديث بيانات المرحلة الدراسية بنجاح.');
    }

    /**
     * حذف المرحلة الدراسية
     */
    public function destroy(Stage $stage)
    {
        if ($stage->students()->count() > 0) {
            return redirect()->route('dashboard.stages.index')
                ->withErrors(['لا يمكن حذف هذه المرحلة لوجود طلاب مسجلين فيها حالياً.']);
        }

        $stage->delete();

        return redirect()->route('dashboard.stages.index')
            ->with('success', 'تم حذف المرحلة الدراسية بنجاح.');
    }


    /**
     * إرجاع المراحل الخاصة بقسم معين بصيغة JSON لاستخدامها في التحديث الديناميكي
     */
    public function getByDepartment(\App\Models\Department $department)
    {
        // جلب المراحل الخاصة بهذا القسم + المراحل العامة (التي department_id فيها فارغ)
        $stages = \App\Models\Stage::where('is_active', true)
            ->where(function ($q) use ($department) {
                $q->where('department_id', $department->id)
                  ->orWhereNull('department_id');
            })
            .orderBy('level')
            ->get(['id', 'name', 'group_name', 'level']);

        return response()->json($stages);
    }

}
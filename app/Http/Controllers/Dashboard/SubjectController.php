<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Subject;
use App\Models\Department;
use App\Models\Stage;
use App\Models\Student;
use Illuminate\Http\Request;

class SubjectController extends Controller
{
    /**
     * عرض قائمة المواد الدراسية مع الفلترة والإحصائيات
     */
    public function index(Request $request)
    {
        $query = Subject::with(['department', 'stage']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%")
                  ->orWhere('teacher_name', 'like', "%{$search}%");
            });
        }

        if ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }

        if ($request->filled('stage_id')) {
            $query->where('stage_id', $request->stage_id);
        }

        if ($request->filled('semester')) {
            $query->where('semester', $request->semester);
        }

        $subjects = $query->latest()->paginate(10)->withQueryString();
        $departments = Department::where('is_active', true)->orderBy('name')->get();
        $stages = Stage::where('is_active', true)->orderBy('level')->get();

        $stats = [
            'total'   => Subject::count(),
            'active'  => Subject::where('is_active', true)->count(),
            'first'   => Subject::where('semester', 'first')->count(),
            'second'  => Subject::where('semester', 'second')->count(),
        ];

        return view('dashboard.subjects.index', compact('subjects', 'departments', 'stages', 'stats'));
    }

    /**
     * صفحة إضافة مادة جديدة
     */
    public function create()
    {
        $departments = Department::where('is_active', true)->orderBy('name')->get();
        $stages = Stage::where('is_active', true)->orderBy('level')->get();

        return view('dashboard.subjects.create', compact('departments', 'stages'));
    }

    /**
     * حفظ المادة الجديدة
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'          => 'required|string|max:255',
            'code'          => 'nullable|string|max:50|unique:subjects,code',
            'teacher_name'  => 'nullable|string|max:255',
            'department_id' => 'required|exists:departments,id',
            'stage_id'      => 'required|exists:stages,id',
            'semester'      => 'required|in:first,second,annual',
            'units'         => 'required|integer|min:1|max:10',
        ]);

        $validated['is_active'] = $request->has('is_active');

        Subject::create($validated);

        return redirect()->route('dashboard.subjects.index')
            ->with('success', 'تمت إضافة المادة الدراسية بنجاح.');
    }

    /**
     * عرض تفاصيل المادة مع قائمة طلاب المرحلة المشمولين بها
     */
    public function show(Request $request, Subject $subject)
    {
        $subject->load(['department', 'stage']);

        // جلب الطلاب الذين ينتمون لنفس قسم ومرحلة هذه المادة
        $studentsQuery = Student::with(['department', 'stage'])
            ->where('department_id', $subject->department_id)
            ->where('stage_id', $subject->stage_id);

        if ($request->filled('search')) {
            $search = $request->search;
            $studentsQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('university_id', 'like', "%{$search}%");
            });
        }

        $students = $studentsQuery->latest()->paginate(12)->withQueryString();

        return view('dashboard.subjects.show', compact('subject', 'students'));
    }

    /**
     * صفحة تعديل المادة
     */
    public function edit(Subject $subject)
    {
        $departments = Department::where('is_active', true)->orderBy('name')->get();
        $stages = Stage::where('is_active', true)->orderBy('level')->get();

        return view('dashboard.subjects.edit', compact('subject', 'departments', 'stages'));
    }

    /**
     * تحديث بيانات المادة
     */
    public function update(Request $request, Subject $subject)
    {
        $validated = $request->validate([
            'name'          => 'required|string|max:255',
            'code'          => 'nullable|string|max:50|unique:subjects,code,' . $subject->id,
            'teacher_name'  => 'nullable|string|max:255',
            'department_id' => 'required|exists:departments,id',
            'stage_id'      => 'required|exists:stages,id',
            'semester'      => 'required|in:first,second,annual',
            'units'         => 'required|integer|min:1|max:10',
        ]);

        $validated['is_active'] = $request->has('is_active');

        $subject->update($validated);

        return redirect()->route('dashboard.subjects.index')
            ->with('success', 'تم تحديث المادة الدراسية بنجاح.');
    }

    /**
     * حذف المادة
     */
    public function destroy(Subject $subject)
    {
        $subject->delete();

        return redirect()->route('dashboard.subjects.index')
            ->with('success', 'تم حذف المادة الدراسية بنجاح.');
    }
}
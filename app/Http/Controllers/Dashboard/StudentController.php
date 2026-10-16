<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Stage;
use App\Models\Student;
use Illuminate\Http\Request;

class StudentController extends Controller
{
    /**
     * عرض قائمة الطلاب مع الإحصائيات والبحث والفلترة
     */
    public function index(Request $request)
    {
       // جلب الطلاب مع بيانات القسم والمرحلة المرتبطتين بهم (Eager Loading لمنع بطء الاستعلام)
       $query = Student::with(['department', 'stage'])->withCount('faceSamples');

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
            'total'    => Student::count(),
            'default'  => Student::where('is_default', true)->count(),
            'verified' => Student::where('is_default', false)->count(),
        ];

        return view('dashboard.students.index', compact('students', 'stats'));
    }

    /**
     * صفحة إضافة طالب يدوياً
     */
    public function create()
    {
        // جلب الأقسام الفعّالة فقط لإظهارها في القائمة المنسدلة
        $departments = Department::where('is_active', true)->orderBy('name')->get();
        $stages = Stage::where('is_active', true)->orderBy('level')->get();
        return view('dashboard.students.create', compact('departments', 'stages'));
    }

    /**
     * عرض ملف الطالب الشامل مع كافة عينات بصمات الوجوه الخاصة به
     */
    public function show(Student $student)
    {
        // جلب علاقات الطالب (القسم، المرحلة، وبصمات الوجوه مرتبة بالأحدث)
        $student->load(['department', 'stage', 'faceSamples' => function($q) {
            $q->latest('created_at');
        }]);

        // إحصائيات العينات حسب مستوى المسافة للطالب
        $sampleStats = [
            'total'  => $student->faceSamples->count(),
            'near'   => $student->faceSamples->where('level', 'near')->count(),
            'medium' => $student->faceSamples->where('level', 'medium')->count(),
            'far'    => $student->faceSamples->where('level', 'far')->count(),
        ];

        return view('dashboard.students.show', compact('student', 'sampleStats'));
    }

    /**
     * حفظ الطالب الجديد في قاعدة البيانات
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'          => 'required|string|max:255',
            'university_id' => 'nullable|string|max:50|unique:students,university_id',
            'department_id' => 'nullable|integer',
            'study_type'    => 'required|in:morning,evening',
            'stage_id' => [
                'required',
                'exists:stages,id',
                function ($attribute, $value, $fail) use ($request) {
                    if ($request->filled('department_id') && $value) {
                        $stage = \App\Models\Stage::find($value);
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

        Student::create($validated);

        return redirect()->route('dashboard.students.index')
            ->with('success', 'تمت إضافة الطالب إلى النظام بنجاح.');
    }

    /**
     * صفحة تعديل بيانات الطالب وتثبيت اسمه
     */
    public function edit(Student $student)
    {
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
        $validated = $request->validate([
            'name'          => 'required|string|max:255',
            'university_id' => 'nullable|string|max:50|unique:students,university_id,' . $student->id,
            'department_id' => 'required|integer',
            'study_type'    => 'required|in:morning,evening',
            'stage_id' => [
                'required',
                'exists:stages,id',
                function ($attribute, $value, $fail) use ($request) {
                    if ($request->filled('department_id') && $value) {
                        $stage = \App\Models\Stage::find($value);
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

        $student->update($validated);

        return redirect()->route('dashboard.students.index')
            ->with('success', 'تم تحديث بيانات الطالب وتثبيت هويته بنجاح.');
    }

    /**
     * حذف الطالب من النظام
     */
    public function destroy(Student $student)
    {
        $student->delete();

        return redirect()->route('dashboard.students.index')
            ->with('success', 'تم حذف سجل الطالب بنجاح.');
    }
}
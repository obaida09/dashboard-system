<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Lecture;
use App\Models\Stage;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class StageController extends Controller
{
    /**
     * عرض المراحل الدراسية (مع عزل القسم لغير مدير النظام)
     */
    public function index(Request $request)
    {
        $user = auth()->user();

        $query = Stage::with('department')->orderBy('level');

        if (! $user->isAdmin()) {
            $query->where('department_id', $user->department_id);
        } elseif ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where('name', 'like', "%{$search}%");
        }

        $stages = $query->paginate(15)->withQueryString();

        $departments = $user->isAdmin()
            ? Department::where('is_active', true)->orderBy('name')->get()
            : Department::where('id', $user->department_id)->get();

        return view('dashboard.stages.index', compact('stages', 'departments'));
    }

    /**
     * صفحة إضافة مرحلة جديدة
     */
    public function create()
    {
        $user = auth()->user();

        $departments = $user->isAdmin()
            ? Department::where('is_active', true)->orderBy('name')->get()
            : Department::where('id', $user->department_id)->get();

        return view('dashboard.stages.create', compact('departments'));
    }

    /**
     * حفظ مرحلة جديدة مع فرض القسم إجبارياً لغير المدير
     */
    public function store(Request $request)
    {
        $user = auth()->user();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'level' => 'nullable|integer|min:1|max:10',
            'department_id' => 'required|exists:departments,id',
            'is_active' => 'nullable|boolean',
        ]);

        $departmentId = $user->isAdmin()
            ? (int) $validated['department_id']
            : (int) $user->department_id;

        Stage::create([
            'name' => $validated['name'],
            'level' => $validated['level'] ?? 1,
            'department_id' => $departmentId,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('dashboard.stages.index')
            ->with('success', 'تم إضافة المرحلة الدراسية بنجاح.');
    }

    /**
     * عرض تفاصيل مرحلة محددة
     */
    public function show(Stage $stage)
    {
        $this->authorizeStageAccess($stage);
        $stage->load('department', 'students');

        return view('dashboard.stages.show', compact('stage'));
    }

    /**
     * صفحة تعديل مرحلة
     */
    public function edit(Stage $stage)
    {
        $this->authorizeStageAccess($stage);
        $user = auth()->user();

        $departments = $user->isAdmin()
            ? Department::where('is_active', true)->orderBy('name')->get()
            : Department::where('id', $user->department_id)->get();

        return view('dashboard.stages.edit', compact('stage', 'departments'));
    }

    /**
     * تحديث بيانات المرحلة مع منع نقلها لقسم آخر من قِبل غير المدير
     */
    public function update(Request $request, Stage $stage)
    {
        $this->authorizeStageAccess($stage);
        $user = auth()->user();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'level' => 'nullable|integer|min:1|max:10',
            'department_id' => 'required|exists:departments,id',
            'is_active' => 'nullable|boolean',
        ]);

        $departmentId = $user->isAdmin()
            ? (int) $validated['department_id']
            : (int) $user->department_id;

        $stage->update([
            'name' => $validated['name'],
            'level' => $validated['level'] ?? $stage->level,
            'department_id' => $departmentId,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('dashboard.stages.index')
            ->with('success', 'تم تحديث بيانات المرحلة بنجاح.');
    }

    /**
     * حذف المرحلة (AJAX Delete + عزل القسم + فحص الترابط)
     */
    public function destroy(Request $request, $stage)
    {
        try {
            $model = $stage instanceof Stage ? $stage : Stage::find($stage);

            if (! $model) {
                $msg = 'المرحلة غير موجودة أو تم حذفها مسبقاً.';
                return $request->expectsJson()
                    ? response()->json(['success' => false, 'message' => $msg], 404)
                    : back()->with('error', $msg);
            }

            if (! $this->canAccessDepartment(auth()->user(), $model->department_id)) {
                $msg = 'لا يمكنك حذف مرحلة تابعة لقسم آخر.';
                return $request->expectsJson()
                    ? response()->json(['success' => false, 'message' => $msg], 403)
                    : back()->with('error', $msg);
            }

            $studentsCount = Student::where('stage_id', $model->id)->count();
            $lecturesCount = Lecture::where('stage_id', $model->id)->count();
            $subjectsCount = Schema::hasColumn('subjects', 'stage_id')
                ? Subject::where('stage_id', $model->id)->count()
                : 0;

            if ($studentsCount > 0 || $lecturesCount > 0 || $subjectsCount > 0) {
                $reasons = [];
                if ($studentsCount > 0) $reasons[] = "{$studentsCount} طالب";
                if ($subjectsCount > 0) $reasons[] = "{$subjectsCount} مادة";
                if ($lecturesCount > 0) $reasons[] = "{$lecturesCount} محاضرة";

                $msg = "لا يمكن حذف «{$model->name}» لارتباطها بـ: " . implode('، ', $reasons) . '.';

                return $request->expectsJson()
                    ? response()->json(['success' => false, 'message' => $msg], 422)
                    : back()->with('error', $msg);
            }

            $name = $model->name;
            $id = $model->id;
            $model->delete();

            $msg = "تم حذف «{$name}» بنجاح.";
            return $request->expectsJson()
                ? response()->json(['success' => true, 'message' => $msg, 'deleted_id' => (int) $id])
                : back()->with('success', $msg);
        } catch (\Throwable $e) {
            $msg = config('app.debug')
                ? 'خطأ: ' . $e->getMessage()
                : 'تعذر حذف المرحلة، حاول مجدداً.';

            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => $msg], 500)
                : back()->with('error', $msg);
        }
    }

    /**
     * جلب مراحل قسم معين ديناميكياً عبر AJAX/Alpine مع فحص صلاحية القسم
     */
    public function getByDepartment(Department $department)
    {
        $user = auth()->user();

        if (! $user->isAdmin() && ! $user->isOperator() && (int) $department->id !== (int) $user->department_id) {
            return response()->json(['message' => 'غير مصرح بالوصول لمراحل هذا القسم.'], 403);
        }

        $stages = Stage::where('department_id', $department->id)
            ->where('is_active', true)
            ->orderBy('level')
            ->get(['id', 'name', 'level']);

        return response()->json($stages);
    }

    // =========================================================================
    // دوال مساعدة للعزل البرمجي
    // =========================================================================

    protected function canAccessDepartment(User $user, ?int $departmentId): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $departmentId !== null && (int) $departmentId === (int) $user->department_id;
    }

    protected function authorizeStageAccess(Stage $stage): void
    {
        if (! $this->canAccessDepartment(auth()->user(), $stage->department_id)) {
            abort(403, 'هذه المرحلة تتبع قسماً آخر ولا تملك صلاحية الوصول إليها.');
        }
    }
}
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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SubjectController extends Controller
{
    /**
     * عرض المواد الدراسية (المدير يرى الكل، المقرر يرى قسمه، والتدريسي يرى مواده فقط)
     */
    public function index(Request $request)
    {
        $user = auth()->user();

        $relations = ['department', 'teachers:id,name'];
        if (method_exists(Subject::class, 'stage')) {
            $relations[] = 'stage';
        }

        $query = Subject::with($relations);

        if (! $user->isAdmin()) {
            $query->where('department_id', $user->department_id);

            // التدريسي يرى المواد المسندة إليه فقط
            if ($user->isTeacher() && ! $user->isCoordinator()) {
                $query->whereIn('id', $user->subjects()->pluck('subjects.id'));
            }
        } elseif ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }

        if ($request->filled('stage_id') && Schema::hasColumn('subjects', 'stage_id')) {
            $query->where('stage_id', $request->stage_id);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $hasCode = Schema::hasColumn('subjects', 'code');
            $hasTeacherName = Schema::hasColumn('subjects', 'teacher_name');

            $query->where(function ($q) use ($search, $hasCode, $hasTeacherName) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhereHas('teachers', fn ($t) => $t->where('name', 'like', "%{$search}%"));

                if ($hasCode) {
                    $q->orWhere('code', 'like', "%{$search}%");
                }
                if ($hasTeacherName) {
                    $q->orWhere('teacher_name', 'like', "%{$search}%");
                }
            });
        }

        $subjects = $query->latest()
            ->paginate(15)
            ->withQueryString()
            ->through(function (Subject $subject) {
                $teacherNames = $subject->teachers->pluck('name')->filter()->implode('، ');
                $subject->display_teacher = $teacherNames ?: ($subject->teacher_name ?: '— غير محدد —');

                return $subject;
            });

        $departments = $user->isAdmin()
            ? Department::where('is_active', true)->orderBy('name')->get()
            : Department::where('id', $user->department_id)->get();

        $stages = $user->isAdmin()
            ? Stage::where('is_active', true)->orderBy('level')->get()
            : Stage::where('department_id', $user->department_id)->where('is_active', true)->orderBy('level')->get();

        return view('dashboard.subjects.index', compact('subjects', 'departments', 'stages'));
    }

    /**
     * صفحة إضافة مادة دراسية جديدة
     */
    public function create()
    {
        $user = auth()->user();

        $departments = $user->isAdmin()
            ? Department::where('is_active', true)->orderBy('name')->get()
            : Department::where('id', $user->department_id)->get();

        $stages = $user->isAdmin()
            ? Stage::where('is_active', true)->orderBy('level')->get()
            : Stage::where('department_id', $user->department_id)->where('is_active', true)->orderBy('level')->get();

        $lecturers = $this->getDepartmentLecturers($user);

        return view('dashboard.subjects.create', compact('departments', 'stages', 'lecturers'));
    }

    /**
     * حفظ مادة دراسية جديدة مع فرض القسم والتحقق من تبعية المرحلة
     */
    public function store(Request $request)
    {
        $user = auth()->user();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50',
            'department_id' => 'required|exists:departments,id',
            'stage_id' => 'nullable|exists:stages,id',
            'is_active' => 'nullable|boolean',
            'teacher_id' => 'nullable|integer|exists:users,id',
        ]);

        $departmentId = $user->isAdmin()
            ? (int) $validated['department_id']
            : (int) $user->department_id;

        // التحقق أن المرحلة المختارة تتبع فعلاً نفس القسم
        if (! empty($validated['stage_id'])) {
            $stageBelongsToDept = Stage::where('id', $validated['stage_id'])
                ->where('department_id', $departmentId)
                ->exists();

            if (! $stageBelongsToDept) {
                return back()->withInput()->withErrors([
                    'stage_id' => 'المرحلة المختارة لا تنتمي إلى هذا القسم.',
                ]);
            }
        }

        $data = [
            'name' => $validated['name'],
            'department_id' => $departmentId,
            'is_active' => $request->boolean('is_active', true),
        ];

        // 2. بعد تحديد $departmentId، تحقق من أن التدريسي يتبع هذا القسم فعلاً:
        $selectedTeacher = null;
        if (! empty($validated['teacher_id'])) {
            $selectedTeacher = $this->resolveValidLecturer((int) $validated['teacher_id'], $departmentId);
            if (! $selectedTeacher) {
                return back()->withInput()->withErrors([
                    'teacher_id' => 'التدريسي المختار لا يتبع القسم المرتبط بهذه المادة أو لا يحمل دور تدريسي.',
                ]);
            }
        }

        if (Schema::hasColumn('subjects', 'code')) {
            $data['code'] = $validated['code'] ?? null;
        }

        if (Schema::hasColumn('subjects', 'stage_id')) {
            $data['stage_id'] = $validated['stage_id'] ?? null;
        }

        // 3. حفظ الاسم/المعرّف إن وُجدت أعمدتها في جدول subjects:
        if (Schema::hasColumn('subjects', 'teacher_name')) {
            $data['teacher_name'] = $selectedTeacher?->name;
        }

        if (Schema::hasColumn('subjects', 'teacher_id')) {
            $data['teacher_id'] = $selectedTeacher?->id;
        }

        $subject = Subject::create($data);

        $subject->teachers()->sync($selectedTeacher ? [$selectedTeacher->id] : []);

        return redirect()->route('dashboard.subjects.index')
            ->with('success', 'تم إضافة المادة الدراسية بنجاح.');
    }

    /**
     * عرض تفاصيل مادة محددة
     */
    public function show(Subject $subject)
    {
        $this->authorizeSubjectAccess($subject);

        $relations = ['department', 'teachers:id,name'];
        if (method_exists(Subject::class, 'stage')) {
            $relations[] = 'stage';
        }
        $subject->load($relations);

        // جلب طلاب نفس القسم والمرحلة المرتبطين بالمادة (استبعاد الحسابات الافتراضية إن أردت)
        $studentsQuery = Student::with('stage')
            ->where('department_id', $subject->department_id);

        if (! empty($subject->stage_id)) {
            $studentsQuery->where('stage_id', $subject->stage_id);
        }

        $students = $studentsQuery->orderBy('name')->get();

        // (اختياري) محاضرات هذه المادة إن كنت تعرضها في صفحة التفاصيل
        $lectures = Lecture::where('subject_id', $subject->id)
            ->with(['stage', 'classroom'])
            ->latest()
            ->take(10)
            ->get();

        return view('dashboard.subjects.show', compact('subject', 'students', 'lectures'));
    }

    /**
     * صفحة تعديل مادة دراسية
     */
    public function edit(Subject $subject)
    {
        $this->authorizeSubjectAccess($subject);
        $user = auth()->user();

        $departments = $user->isAdmin()
            ? Department::where('is_active', true)->orderBy('name')->get()
            : Department::where('id', $user->department_id)->get();

        $stages = $user->isAdmin()
            ? Stage::where('is_active', true)->orderBy('level')->get()
            : Stage::where('department_id', $user->department_id)->where('is_active', true)->orderBy('level')->get();

        $lecturers = $this->getDepartmentLecturers($user);

        // جلب معرّف التدريسي المرتبط حالياً بالمادة (من جدول الربط أو بمطابقة الاسم القديم)
        $currentTeacherId = $subject->teachers()->value('users.id');
        if (! $currentTeacherId && ! empty($subject->teacher_name)) {
            $currentTeacherId = $lecturers
                ->where('department_id', $subject->department_id)
                ->firstWhere('name', $subject->teacher_name)?->id;
        }

        return view('dashboard.subjects.edit', compact('subject', 'departments', 'stages', 'lecturers', 'currentTeacherId'));
    }

    /**
     * تحديث بيانات المادة الدراسية
     */
    public function update(Request $request, Subject $subject)
    {
        $this->authorizeSubjectAccess($subject);
        $user = auth()->user();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50',
            'department_id' => 'required|exists:departments,id',
            'stage_id' => 'nullable|exists:stages,id',
            'is_active' => 'nullable|boolean',
            'teacher_id' => 'nullable|integer|exists:users,id',
        ]);

        $departmentId = $user->isAdmin()
            ? (int) $validated['department_id']
            : (int) $user->department_id;

        if (! empty($validated['stage_id'])) {
            $stageBelongsToDept = Stage::where('id', $validated['stage_id'])
                ->where('department_id', $departmentId)
                ->exists();

            if (! $stageBelongsToDept) {
                return back()->withInput()->withErrors([
                    'stage_id' => 'المرحلة المختارة لا تنتمي إلى هذا القسم.',
                ]);
            }
        }

        $data = [
            'name' => $validated['name'],
            'department_id' => $departmentId,
            'is_active' => $request->boolean('is_active', true),
        ];

        // 2. بعد تحديد $departmentId، تحقق من أن التدريسي يتبع هذا القسم فعلاً:
        $selectedTeacher = null;
        if (! empty($validated['teacher_id'])) {
            $selectedTeacher = $this->resolveValidLecturer((int) $validated['teacher_id'], $departmentId);
            if (! $selectedTeacher) {
                return back()->withInput()->withErrors([
                    'teacher_id' => 'التدريسي المختار لا يتبع القسم المرتبط بهذه المادة أو لا يحمل دور تدريسي.',
                ]);
            }
        }

        if (Schema::hasColumn('subjects', 'code')) {
            $data['code'] = $validated['code'] ?? null;
        }

        if (Schema::hasColumn('subjects', 'stage_id')) {
            $data['stage_id'] = $validated['stage_id'] ?? null;
        }

        // 3. حفظ الاسم/المعرّف إن وُجدت أعمدتها في جدول subjects:
        if (Schema::hasColumn('subjects', 'teacher_name')) {
            $data['teacher_name'] = $selectedTeacher?->name;
        }

        if (Schema::hasColumn('subjects', 'teacher_id')) {
            $data['teacher_id'] = $selectedTeacher?->id;
        }

        $subject->update($data);
        $subject->teachers()->sync($selectedTeacher ? [$selectedTeacher->id] : []);

        return redirect()->route('dashboard.subjects.index')
            ->with('success', 'تم تحديث المادة الدراسية بنجاح.');
    }

    /**
     * حذف المادة (AJAX Delete + عزل القسم + فحص المحاضرات المرتبطة)
     */
    public function destroy(Request $request, $subject)
    {
        try {
            $model = $subject instanceof Subject ? $subject : Subject::find($subject);

            if (! $model) {
                $msg = 'المادة غير موجودة أو تم حذفها مسبقاً.';

                return $request->expectsJson()
                    ? response()->json(['success' => false, 'message' => $msg], 404)
                    : back()->with('error', $msg);
            }

            if (! $this->canAccessSubject(auth()->user(), $model)) {
                $msg = 'لا يمكنك حذف مادة تابعة لقسم آخر.';

                return $request->expectsJson()
                    ? response()->json(['success' => false, 'message' => $msg], 403)
                    : back()->with('error', $msg);
            }

            $lecturesCount = Lecture::where('subject_id', $model->id)->count();

            if ($lecturesCount > 0) {
                $msg = "لا يمكن حذف مادة «{$model->name}» لوجود {$lecturesCount} محاضرة مسجلة بها.";

                return $request->expectsJson()
                    ? response()->json(['success' => false, 'message' => $msg], 422)
                    : back()->with('error', $msg);
            }

            $name = $model->name;
            $id = $model->id;

            DB::transaction(function () use ($model) {
                // فك ارتباط المادة بالتدريسيين قبل الحذف
                if (Schema::hasTable('subject_user')) {
                    DB::table('subject_user')->where('subject_id', $model->id)->delete();
                }

                $model->delete();
            });

            $msg = "تم حذف مادة «{$name}» بنجاح.";

            return $request->expectsJson()
                ? response()->json(['success' => true, 'message' => $msg, 'deleted_id' => (int) $id])
                : back()->with('success', $msg);
        } catch (\Throwable $e) {
            $msg = config('app.debug')
                ? 'خطأ: '.$e->getMessage()
                : 'تعذر حذف المادة، حاول مجدداً.';

            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => $msg], 500)
                : back()->with('error', $msg);
        }
    }

    /**
     * جلب التدريسيين النشطين (بدور lecturer فقط) مع عزل القسم لغير المدير
     */
    protected function getDepartmentLecturers(User $user)
    {
        return User::query()
            ->where('is_active', true)
            ->whereHas('roles', fn ($q) => $q->where('name', 'lecturer'))
            ->when(! $user->isAdmin(), fn ($q) => $q->where('department_id', $user->department_id))
            ->orderBy('name')
            ->get(['id', 'name', 'department_id']);
    }

    /**
     * التحقق من أن التدريسي المختار نشط ويحمل دور lecturer ويتبع نفس قسم المادة
     */
    protected function resolveValidLecturer(?int $teacherId, int $departmentId): ?User
    {
        if (! $teacherId) {
            return null;
        }

        return User::query()
            ->where('id', $teacherId)
            ->where('department_id', $departmentId)
            ->where('is_active', true)
            ->whereHas('roles', fn ($q) => $q->where('name', 'lecturer'))
            ->first();
    }

    // =========================================================================
    // دوال مساعدة للعزل البرمجي
    // =========================================================================

    protected function canAccessSubject(User $user, Subject $subject): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ((int) $subject->department_id !== (int) $user->department_id) {
            return false;
        }

        if ($user->isTeacher() && ! $user->isCoordinator()) {
            return $user->subjects()->where('subjects.id', $subject->id)->exists();
        }

        return true;
    }

    protected function authorizeSubjectAccess(Subject $subject): void
    {
        if (! $this->canAccessSubject(auth()->user(), $subject)) {
            abort(403, 'ليس لديك صلاحية للوصول إلى هذه المادة.');
        }
    }
}

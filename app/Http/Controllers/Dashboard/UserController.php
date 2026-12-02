<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    /**
     * تسميات عربية للأدوار الأساسية للعرض في الواجهات.
     */
    private const ROLE_LABELS = [
        'admin'       => 'مدير النظام',
        'coordinator' => 'مقرر / رئيس قسم',
        'lecturer'    => 'تدريسي',
        'operator'    => 'فني بث وذكاء اصطناعي',
    ];

    public function index(Request $request)
    {
        $actor = auth()->user();

        $query = User::with(['roles', 'department'])
            ->withCount('subjects');

        // عزل غير المديرين داخل قسمهم فقط ومنعهم من رؤية حسابات المدراء
        if (! $actor->isAdmin()) {
            $query->where('department_id', $actor->department_id)
                ->whereDoesntHave('roles', fn ($q) => $q->where('name', 'admin'));
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role')) {
            $query->whereHas('roles', fn ($q) => $q->where('name', $request->role));
        }

        if ($actor->isAdmin() && $request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }

        $users = $query->latest()->paginate(15)->withQueryString();
        $roles = $this->getAssignableRoles($actor);
        $departments = $actor->isAdmin()
            ? Department::where('is_active', true)->orderBy('name')->get()
            : Department::where('id', $actor->department_id)->get();
        $roleLabels = self::ROLE_LABELS;

        return view('dashboard.users.index', compact('users', 'roles', 'departments', 'roleLabels'));
    }

    public function create()
    {
        $actor = auth()->user();
        $roles = $this->getAssignableRoles($actor);
        $departments = $actor->isAdmin()
            ? Department::where('is_active', true)->orderBy('name')->get()
            : Department::where('id', $actor->department_id)->get();

        $subjectsQuery = Subject::where('is_active', true)->orderBy('name');
        if (! $actor->isAdmin()) {
            $subjectsQuery->where('department_id', $actor->department_id);
        }
        $subjects = $subjectsQuery->get();
        $roleLabels = self::ROLE_LABELS;

        return view('dashboard.users.create', compact('roles', 'departments', 'subjects', 'roleLabels'));
    }

    public function store(Request $request)
    {
        $actor = auth()->user();
        $allowedRoles = $this->getAssignableRoles($actor)->pluck('name')->toArray();

        $validated = $request->validate([
            'name'          => 'required|string|max:255',
            'email'         => 'required|email|max:255|unique:users,email',
            'password'      => 'required|string|min:8|confirmed',
            'role_name'     => ['required', 'string', Rule::in($allowedRoles)],
            'department_id' => [
                Rule::requiredIf(fn () => in_array($request->input('role_name'), ['coordinator', 'lecturer'], true)),
                'nullable',
                'exists:departments,id',
            ],
            'is_active'     => 'nullable|boolean',
            'subject_ids'   => 'nullable|array',
            'subject_ids.*' => 'integer|exists:subjects,id',
        ]);

        // فرض القسم إجبارياً لغير المديرين (حماية ضد التلاعب بالطلب)
        $departmentId = $actor->isAdmin()
            ? ($validated['department_id'] ?? null)
            : $actor->department_id;

        if (in_array($validated['role_name'], ['admin', 'operator'], true)) {
            $departmentId = null;
        }

        $user = DB::transaction(function () use ($validated, $departmentId, $request) {
            $user = User::create([
                'name'          => $validated['name'],
                'email'         => $validated['email'],
                'password'      => $validated['password'],
                'role'          => $validated['role_name'],
                'department_id' => $departmentId,
                'is_active'     => $request->boolean('is_active', true),
            ]);

            $user->syncRoles([$validated['role_name']]);

            if ($validated['role_name'] === 'lecturer') {
                $validSubjects = $this->filterSubjectsByDepartment($validated['subject_ids'] ?? [], $departmentId);
                $user->subjects()->sync($validSubjects);
            }

            return $user;
        });

        return redirect()->route('dashboard.users.index')
            ->with('success', "تم إنشاء حساب المستخدم «{$user->name}» بنجاح.");
    }

    public function edit(User $user)
    {
        $actor = auth()->user();
        $this->authorizeTargetUser($actor, $user);

        $roles = $this->getAssignableRoles($actor);
        $departments = $actor->isAdmin()
            ? Department::where('is_active', true)->orderBy('name')->get()
            : Department::where('id', $actor->department_id)->get();

        $subjectsQuery = Subject::where('is_active', true)->orderBy('name');
        if (! $actor->isAdmin()) {
            $subjectsQuery->where('department_id', $actor->department_id);
        }
        $subjects = $subjectsQuery->get();
        $selectedSubjects = $user->subjects()->pluck('subjects.id')->toArray();
        $currentRole = $user->roles->first()?->name ?? $user->role;
        $roleLabels = self::ROLE_LABELS;

        return view('dashboard.users.edit', compact(
            'user',
            'roles',
            'departments',
            'subjects',
            'selectedSubjects',
            'currentRole',
            'roleLabels'
        ));
    }

    public function update(Request $request, User $user)
    {
        $actor = auth()->user();
        $this->authorizeTargetUser($actor, $user);

        $allowedRoles = $this->getAssignableRoles($actor)->pluck('name')->toArray();

        $validated = $request->validate([
            'name'          => 'required|string|max:255',
            'email'         => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password'      => 'nullable|string|min:8|confirmed',
            'role_name'     => ['required', 'string', Rule::in($allowedRoles)],
            'department_id' => [
                Rule::requiredIf(fn () => in_array($request->input('role_name'), ['coordinator', 'lecturer'], true)),
                'nullable',
                'exists:departments,id',
            ],
            'is_active'     => 'nullable|boolean',
            'subject_ids'   => 'nullable|array',
            'subject_ids.*' => 'integer|exists:subjects,id',
        ]);

        // منع المستخدم من إزالة صلاحية المدير عن نفسه أو تعطيل حسابه الشخصي
        if ($user->id === $actor->id) {
            if ($actor->isAdmin() && $validated['role_name'] !== 'admin') {
                return back()->withInput()->withErrors(['role_name' => 'لا يمكنك سحب صلاحية مدير النظام من حسابك الشخصي.']);
            }
            if (! $request->boolean('is_active', true)) {
                return back()->withInput()->withErrors(['is_active' => 'لا يمكنك تعطيل حسابك الشخصي أثناء تسجيل الدخول.']);
            }
        }

        // منع سحب صلاحية أو تعطيل آخر مدير نظام نشط
        if ($user->hasRole('admin') && ($validated['role_name'] !== 'admin' || ! $request->boolean('is_active', true))) {
            $otherActiveAdmins = User::role('admin')
                ->where('id', '!=', $user->id)
                ->where('is_active', true)
                ->count();

            if ($otherActiveAdmins === 0) {
                return back()->withInput()->withErrors(['role_name' => 'يجب أن يبقى مدير نظام نشط واحد على الأقل في النظام.']);
            }
        }

        $departmentId = $actor->isAdmin()
            ? ($validated['department_id'] ?? null)
            : $actor->department_id;

        if (in_array($validated['role_name'], ['admin', 'operator'], true)) {
            $departmentId = null;
        }

        DB::transaction(function () use ($user, $validated, $departmentId, $request) {
            $data = [
                'name'          => $validated['name'],
                'email'         => $validated['email'],
                'role'          => $validated['role_name'],
                'department_id' => $departmentId,
                'is_active'     => $request->boolean('is_active', true),
            ];

            if (! empty($validated['password'])) {
                $data['password'] = $validated['password'];
            }

            $user->update($data);
            $user->syncRoles([$validated['role_name']]);

            if ($validated['role_name'] === 'lecturer') {
                $validSubjects = $this->filterSubjectsByDepartment($validated['subject_ids'] ?? [], $departmentId);
                $user->subjects()->sync($validSubjects);
            } else {
                $user->subjects()->detach();
            }
        });

        return redirect()->route('dashboard.users.index')
            ->with('success', "تم تحديث بيانات المستخدم «{$user->name}» بنجاح.");
    }

    /**
     * تفعيل / تعطيل حساب المستخدم لحظياً عبر AJAX
     */
    public function toggleStatus(Request $request, User $user)
    {
        $actor = auth()->user();
        $this->authorizeTargetUser($actor, $user);

        if ($user->id === $actor->id) {
            return response()->json([
                'success' => false,
                'message' => 'لا يمكنك تعطيل حسابك الشخصي.',
            ], 422);
        }

        if ($user->is_active && $user->hasRole('admin')) {
            $otherActiveAdmins = User::role('admin')
                ->where('id', '!=', $user->id)
                ->where('is_active', true)
                ->count();

            if ($otherActiveAdmins === 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'لا يمكن تعطيل آخر مدير نظام نشط.',
                ], 422);
            }
        }

        $user->update(['is_active' => ! $user->is_active]);

        $statusText = $user->is_active ? 'تفعيل' : 'تعطيل';
        $message = "تم {$statusText} حساب «{$user->name}» بنجاح.";

        if ($request->expectsJson()) {
            return response()->json([
                'success'   => true,
                'is_active' => (bool) $user->is_active,
                'message'   => $message,
            ]);
        }

        return back()->with('success', $message);
    }

    public function destroy(Request $request, $user)
    {
        try {
            $actor = auth()->user();
            $model = $user instanceof User ? $user : User::find($user);

            if (! $model) {
                $msg = 'المستخدم غير موجود أو تم حذفه مسبقاً.';
                return $request->expectsJson()
                    ? response()->json(['success' => false, 'message' => $msg], 404)
                    : back()->with('error', $msg);
            }

            if ($model->id === $actor->id) {
                $msg = 'لا يمكنك حذف حسابك الشخصي.';
                return $request->expectsJson()
                    ? response()->json(['success' => false, 'message' => $msg], 422)
                    : back()->with('error', $msg);
            }

            if (! $this->canManageUser($actor, $model)) {
                $msg = 'ليس لديك صلاحية لحذف هذا المستخدم.';
                return $request->expectsJson()
                    ? response()->json(['success' => false, 'message' => $msg], 403)
                    : back()->with('error', $msg);
            }

            if ($model->hasRole('admin')) {
                $otherAdmins = User::role('admin')->where('id', '!=', $model->id)->count();
                if ($otherAdmins === 0) {
                    $msg = 'لا يمكن حذف آخر مدير نظام في التطبيق.';
                    return $request->expectsJson()
                        ? response()->json(['success' => false, 'message' => $msg], 422)
                        : back()->with('error', $msg);
                }
            }

            $name = $model->name;
            $id = $model->id;

            DB::transaction(function () use ($model) {
                $model->subjects()->detach();
                $model->syncRoles([]);
                $model->delete();
            });

            $msg = "تم حذف المستخدم «{$name}» بنجاح.";
            return $request->expectsJson()
                ? response()->json(['success' => true, 'message' => $msg, 'deleted_id' => (int) $id])
                : back()->with('success', $msg);
        } catch (\Throwable $e) {
            $msg = config('app.debug') ? 'خطأ: ' . $e->getMessage() : 'تعذر حذف المستخدم، حاول مجدداً.';
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => $msg], 500)
                : back()->with('error', $msg);
        }
    }

    /**
     * الأدوار التي يُسمح للمستخدم الحالي بإسنادها.
     */
    private function getAssignableRoles(User $actor)
    {
        if ($actor->isAdmin()) {
            return Role::orderBy('id')->get();
        }

        // مقرر القسم يضيف ويدير التدريسيين في قسمه فقط
        return Role::where('name', 'lecturer')->get();
    }

    /**
     * فحص هل يملك المستخدم الحالي صلاحية إدارة المستخدم المستهدف.
     */
    private function canManageUser(User $actor, User $target): bool
    {
        if ($actor->isAdmin()) {
            return true;
        }

        if ($target->hasRole(['admin', 'coordinator', 'operator'])) {
            return false;
        }

        return (int) $target->department_id === (int) $actor->department_id;
    }

    private function authorizeTargetUser(User $actor, User $target): void
    {
        if (! $this->canManageUser($actor, $target)) {
            abort(403, 'ليس لديك صلاحية لإدارة هذا المستخدم.');
        }
    }

    /**
     * ضمان أن المواد المسندة للتدريسي تنتمي فعلاً لقسمه.
     */
    private function filterSubjectsByDepartment(array $subjectIds, ?int $departmentId): array
    {
        if (empty($subjectIds) || ! $departmentId) {
            return [];
        }

        return Subject::where('department_id', $departmentId)
            ->whereIn('id', $subjectIds)
            ->pluck('id')
            ->toArray();
    }
}
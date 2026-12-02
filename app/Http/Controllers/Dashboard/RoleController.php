<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleController extends Controller
{
    /**
     * الأدوار الأساسية للنظام التي لا يُسمح بحذفها.
     */
    private const PROTECTED_ROLES = ['admin', 'coordinator', 'lecturer', 'operator'];

    /**
     * تسميات عربية واضحة للصلاحيات لتسهيل القراءة في لوحة التحكم.
     */
    private const PERMISSION_LABELS = [
        'departments.view'             => 'عرض الأقسام',
        'departments.manage'           => 'إدارة الأقسام (إضافة/تعديل/حذف)',
        'stages.view'                  => 'عرض المراحل',
        'stages.manage'                => 'إدارة المراحل',
        'subjects.view'                => 'عرض المواد',
        'subjects.manage'              => 'إدارة المواد',
        'classrooms.view'              => 'عرض القاعات والكاميرات',
        'classrooms.manage'            => 'إدارة القاعات والكاميرات',
        'students.view'                => 'عرض الطلاب',
        'students.create'              => 'إضافة طالب',
        'students.edit'                => 'تعديل بيانات طالب',
        'students.delete'              => 'حذف طالب نهائياً',
        'face_samples.view'            => 'عرض عينات الوجوه',
        'face_samples.delete'          => 'حذف عينات الوجوه',
        'lectures.view'                => 'عرض المحاضرات',
        'lectures.create'              => 'جدولة/فتح محاضرة',
        'lectures.start'               => 'بدء المحاضرة',
        'lectures.end'                 => 'إنهاء المحاضرة',
        'lectures.delete'              => 'حذف محاضرة',
        'attendances.update'           => 'تعديل حضور طالب يدوياً',
        'attendances.override_completed' => 'تعديل حضور محاضرة منتهية',
        'reports.view'                 => 'عرض التقارير',
        'reports.export'               => 'تصدير التقارير',
        'ai_engine.manage'             => 'إدارة محرك الذكاء الاصطناعي',
        'users.view'                   => 'عرض المستخدمين',
        'users.create'                 => 'إضافة مستخدم',
        'users.edit'                   => 'تعديل مستخدم',
        'users.delete'                 => 'حذف مستخدم',
        'roles.view'                   => 'عرض الأدوار والصلاحيات',
        'roles.manage'                 => 'إدارة الأدوار والصلاحيات',
    ];

    /**
     * عناوين المجموعات لعرض الصلاحيات بشكل منظم.
     */
    private const GROUP_LABELS = [
        'departments' => 'الأقسام العلمية',
        'stages'      => 'المراحل الدراسية',
        'subjects'    => 'المواد الدراسية',
        'classrooms'  => 'القاعات والكاميرات',
        'students'    => 'الطلاب',
        'face_samples'=> 'بصمات وعينات الوجوه',
        'lectures'    => 'المحاضرات',
        'attendances' => 'سجلات الحضور',
        'reports'     => 'التقارير',
        'ai_engine'   => 'محرك الذكاء الاصطناعي',
        'users'       => 'المستخدمون',
        'roles'       => 'الأدوار والصلاحيات',
    ];

    public function index()
    {
        $roles = Role::withCount(['permissions', 'users'])->orderBy('id')->get();
        $protectedRoles = self::PROTECTED_ROLES;

        return view('dashboard.roles.index', compact('roles', 'protectedRoles'));
    }

    public function create()
    {
        $groupedPermissions = $this->getGroupedPermissions();

        return view('dashboard.roles.create', compact('groupedPermissions'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:60',
                'regex:/^[a-z0-9_-]+$/',
                Rule::unique('roles', 'name')->where('guard_name', 'web'),
            ],
            'permissions' => 'nullable|array',
            'permissions.*' => 'string|exists:permissions,name',
        ], [
            'name.regex' => 'اسم الدور يجب أن يكون بالإنجليزية بحروف صغيرة أو أرقام أو شرطة سفلية (_) مثل: lab_supervisor.',
        ]);

        $role = Role::create([
            'name' => $validated['name'],
            'guard_name' => 'web',
        ]);

        $role->syncPermissions($validated['permissions'] ?? []);
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        return redirect()->route('dashboard.roles.index')
            ->with('success', "تم إنشاء الدور «{$role->name}» وتعيين صلاحياته بنجاح.");
    }

    public function edit(Role $role)
    {
        $groupedPermissions = $this->getGroupedPermissions();
        $rolePermissions = $role->permissions->pluck('name')->toArray();
        $isProtected = in_array($role->name, self::PROTECTED_ROLES, true);

        return view('dashboard.roles.edit', compact('role', 'groupedPermissions', 'rolePermissions', 'isProtected'));
    }

    public function update(Request $request, Role $role)
    {
        $isProtected = in_array($role->name, self::PROTECTED_ROLES, true);

        $rules = [
            'permissions' => 'nullable|array',
            'permissions.*' => 'string|exists:permissions,name',
        ];

        if (! $isProtected) {
            $rules['name'] = [
                'required',
                'string',
                'max:60',
                'regex:/^[a-z0-9_-]+$/',
                Rule::unique('roles', 'name')->where('guard_name', 'web')->ignore($role->id),
            ];
        }

        $validated = $request->validate($rules);

        if (! $isProtected && isset($validated['name'])) {
            $role->update(['name' => $validated['name']]);
        }

        $role->syncPermissions($validated['permissions'] ?? []);
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        return redirect()->route('dashboard.roles.index')
            ->with('success', "تم تحديث صلاحيات الدور «{$role->name}» بنجاح.");
    }

    public function destroy(Request $request, $role)
    {
        try {
            $model = $role instanceof Role ? $role : Role::find($role);

            if (! $model) {
                $msg = 'الدور غير موجود أو تم حذفه مسبقاً.';
                return $request->expectsJson()
                    ? response()->json(['success' => false, 'message' => $msg], 404)
                    : back()->with('error', $msg);
            }

            if (in_array($model->name, self::PROTECTED_ROLES, true)) {
                $msg = "لا يمكن حذف الدور الأساسي «{$model->name}» لأنه جزء من بنية النظام.";
                return $request->expectsJson()
                    ? response()->json(['success' => false, 'message' => $msg], 422)
                    : back()->with('error', $msg);
            }

            if ($model->users()->count() > 0) {
                $msg = "لا يمكن حذف الدور «{$model->name}» لارتباطه بمستخدمين حاليين. انقلهم أولاً إلى دور آخر.";
                return $request->expectsJson()
                    ? response()->json(['success' => false, 'message' => $msg], 422)
                    : back()->with('error', $msg);
            }

            $roleName = $model->name;
            $roleId = $model->id;
            $model->delete();
            app()[PermissionRegistrar::class]->forgetCachedPermissions();

            $msg = "تم حذف الدور «{$roleName}» بنجاح.";
            return $request->expectsJson()
                ? response()->json(['success' => true, 'message' => $msg, 'deleted_id' => (int) $roleId])
                : back()->with('success', $msg);
        } catch (\Throwable $e) {
            $msg = config('app.debug') ? 'خطأ: ' . $e->getMessage() : 'تعذر حذف الدور، حاول مجدداً.';
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => $msg], 500)
                : back()->with('error', $msg);
        }
    }

    private function getGroupedPermissions(): array
    {
        $all = Permission::orderBy('name')->get();
        $groups = [];

        foreach ($all as $perm) {
            $prefix = explode('.', $perm->name)[0] ?? 'other';
            $groups[$prefix][] = [
                'name' => $perm->name,
                'label' => self::PERMISSION_LABELS[$perm->name] ?? $perm->name,
            ];
        }

        $result = [];
        foreach ($groups as $prefix => $items) {
            $result[] = [
                'key' => $prefix,
                'title' => self::GROUP_LABELS[$prefix] ?? ucfirst($prefix),
                'items' => $items,
            ];
        }

        return $result;
    }
}
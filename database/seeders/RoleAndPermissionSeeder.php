<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleAndPermissionSeeder extends Seeder
{
    public function run(): void
    {
        // 1. مسح كاش الصلاحيات قبل التعديل
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 2. مصفوفة الصلاحيات الموحّدة للنظام
        $permissions = [
            // الهيكل الأكاديمي
            'departments.view',
            'departments.manage',
            'stages.view',
            'stages.manage',
            'subjects.view',
            'subjects.manage',

            // القاعات والكاميرات
            'classrooms.view',
            'classrooms.manage',

            // الطلاب وبصمات الوجوه
            'students.view',
            'students.create',
            'students.edit',
            'students.delete',
            'face_samples.view',
            'face_samples.delete',

            // المحاضرات والحضور
            'lectures.view',
            'lectures.create',
            'lectures.start',
            'lectures.end',
            'lectures.delete',
            'attendances.update',
            'attendances.override_completed',

            // التقارير ومحرك الذكاء الاصطناعي
            'reports.view',
            'reports.export',
            'ai_engine.manage',

            // المستخدمون والأدوار
            'users.view',
            'users.create',
            'users.edit',
            'users.delete',
            'roles.view',
            'roles.manage',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        // 3. إنشاء الأدوار الأربعة وتوزيع صلاحيات كل دور
        $adminRole = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $adminRole->syncPermissions($permissions);

        $coordinatorRole = Role::firstOrCreate(['name' => 'coordinator', 'guard_name' => 'web']);
        $coordinatorRole->syncPermissions([
            'departments.view',
            'stages.view',
            'stages.manage',
            'subjects.view',
            'subjects.manage',
            'classrooms.view',
            'students.view',
            'students.create',
            'students.edit',
            'students.delete',
            'face_samples.view',
            'face_samples.delete',
            'lectures.view',
            'lectures.create',
            'lectures.start',
            'lectures.end',
            'lectures.delete',
            'attendances.update',
            'attendances.override_completed',
            'reports.view',
            'reports.export',
            'users.view',
            'users.create',
            'users.edit',
        ]);

        $lecturerRole = Role::firstOrCreate(['name' => 'lecturer', 'guard_name' => 'web']);
        $lecturerRole->syncPermissions([
            'departments.view',
            'subjects.view',
            'classrooms.view',
            'students.view',
            'face_samples.view',
            'lectures.view',
            'lectures.create',
            'lectures.start',
            'lectures.end',
            'attendances.update',
            'reports.view',
            'reports.export',
        ]);

        $operatorRole = Role::firstOrCreate(['name' => 'operator', 'guard_name' => 'web']);
        $operatorRole->syncPermissions([
            'departments.view',
            'classrooms.view',
            'classrooms.manage',
            'students.view',
            'students.edit',
            'face_samples.view',
            'face_samples.delete',
            'ai_engine.manage',
        ]);

        // 4. ترحيل المستخدمين الحاليين تلقائياً من عمود role القديم إلى أدوار Spatie
        $roleMap = [
            'admin' => 'admin',
            'department_head' => 'coordinator',
            'rapporteur' => 'coordinator',
            'coordinator' => 'coordinator',
            'teacher' => 'lecturer',
            'lecturer' => 'lecturer',
            'operator' => 'operator',
        ];

        User::query()->each(function (User $user) use ($roleMap) {
            if ($user->roles()->exists()) {
                return;
            }

            $mappedRole = $roleMap[$user->role ?? ''] ?? null;
            if ($mappedRole) {
                $user->assignRole($mappedRole);
            }
        });
    }
}
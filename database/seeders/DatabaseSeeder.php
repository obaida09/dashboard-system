<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. أولاً: إنشاء الأقسام والمراحل، ثم الأدوار والصلاحيات
        $this->call([
            AcademicSeeder::class,
            RoleAndPermissionSeeder::class,
        ]);

        // 2. ثانياً: إنشاء المستخدمين وربطهم بأدوار Spatie بأمان (بدون تكرار)
        $admin = User::firstOrCreate(
            ['email' => 'admin@college.edu'],
            [
                'name' => 'الأدمن العام',
                'password' => '12345678',
                'role' => 'admin',
                'is_active' => true,
            ]
        );
        $admin->syncRoles(['admin']);

        $rapporteur = User::firstOrCreate(
            ['email' => 'rapporteur@college.edu'],
            [
                'name' => 'مقرر قسم الذكاء الاصطناعي',
                'password' => '12345678',
                'role' => 'rapporteur',
                'department_id' => 1,
                'is_active' => true,
            ]
        );
        $rapporteur->syncRoles(['coordinator']);

        $head = User::firstOrCreate(
            ['email' => 'head@college.edu'],
            [
                'name' => 'رئيس قسم الذكاء الاصطناعي',
                'password' => '12345678',
                'role' => 'department_head',
                'department_id' => 1,
                'is_active' => true,
            ]
        );
        $head->syncRoles(['coordinator']);

        $teacher = User::firstOrCreate(
            ['email' => 'teacher@college.edu'],
            [
                'name' => 'د. أحمد محمود (تدريسي)',
                'password' => '12345678',
                'role' => 'teacher',
                'department_id' => 1,
                'is_active' => true,
            ]
        );
        $teacher->syncRoles(['lecturer']);

        $operator = User::firstOrCreate(
            ['email' => 'operator@college.edu'],
            [
                'name' => 'فني البث والذكاء الاصطناعي',
                'password' => '12345678',
                'role' => 'operator',
                'is_active' => true,
            ]
        );
        $operator->syncRoles(['operator']);
    }
}
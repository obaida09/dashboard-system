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
        // 1. الأدمن العام (صلاحية كاملة)
        \App\Models\User::create([
            'name' => 'الأدمن العام',
            'email' => 'admin@college.edu',
            'password' => bcrypt('12345678'),
            'role' => 'admin',
        ]);

        // 2. مقرر القسم (يُدار قسم هندسة الذكاء الاصطناعي مثلاً)
        \App\Models\User::create([
            'name' => 'مقرر قسم الذكاء الاصطناعي',
            'email' => 'rapporteur@college.edu',
            'password' => bcrypt('12345678'),
            'role' => 'rapporteur',
            'department_id' => 1, // معرف قسم الذكاء الاصطناعي
        ]);

        // 3. رئيس القسم
        \App\Models\User::create([
            'name' => 'رئيس قسم الذكاء الاصطناعي',
            'email' => 'head@college.edu',
            'password' => bcrypt('12345678'),
            'role' => 'department_head',
            'department_id' => 1,
        ]);

        // 4. أستاذ المادة (تدريسي)
        \App\Models\User::create([
            'name' => 'د. أحمد محمود (تدريسي)',
            'email' => 'teacher@college.edu',
            'password' => bcrypt('12345678'),
            'role' => 'teacher',
            'department_id' => 1,
        ]);

        // استدعاء الأقسام والمراحل التي بنيناها سابقاً
        $this->call([AcademicSeeder::class]);
    }
}

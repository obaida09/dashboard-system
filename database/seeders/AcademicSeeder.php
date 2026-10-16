<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Department;
use App\Models\Stage;
use App\Models\Subject;

class AcademicSeeder extends Seeder
{
    public function run(): void
    {
        // 1. إنشاء الأقسام العلمية
        $aiDept = Department::create([
            'name' => 'هندسة الذكاء الاصطناعي',
            'code' => 'AI-ENG',
            'head_of_department' => 'د. أحمد محمود',
            'description' => 'قسم متخصص في تقنيات تعلم الآلة والشبكات العصبية.',
            'is_active' => true,
        ]);

        $ceDept = Department::create([
            'name' => 'هندسة تقنيات الحاسوب',
            'code' => 'CTE',
            'head_of_department' => 'د. سارة علي',
            'description' => 'قسم يدمج بين المكونات المادية (Hardware) والبرمجيات.',
            'is_active' => true,
        ]);

        // 2. إنشاء المراحل الدراسية لقسم الذكاء الاصطناعي
        $aiStages = [];
        $levels = ['الأولى', 'الثانية', 'الثالثة', 'الرابعة'];
        
        foreach ($levels as $index => $levelName) {
            $aiStages[] = Stage::create([
                'name' => "المرحلة $levelName",
                'level' => $index + 1,
                'group_name' => 'عام',
                'department_id' => $aiDept->id,
                'academic_year' => '2025-2026',
                'is_active' => true,
            ]);
        }

        // إنشاء المراحل الدراسية لقسم تقنيات الحاسوب
        $ceStages = [];
        foreach ($levels as $index => $levelName) {
            $ceStages[] = Stage::create([
                'name' => "المرحلة $levelName",
                'level' => $index + 1,
                'group_name' => 'عام',
                'department_id' => $ceDept->id,
                'academic_year' => '2025-2026',
                'is_active' => true,
            ]);
        }

        // 3. إنشاء المواد الدراسية (نموذج لمواد قسم الذكاء الاصطناعي)
        $aiSubjects = [
            // مواد المرحلة الأولى
            ['name' => 'البرمجة المهيكلة (C++)', 'code' => 'AI101', 'stage_id' => $aiStages[0]->id, 'semester' => 'first'],
            ['name' => 'الرياضيات المتقطعة', 'code' => 'AI102', 'stage_id' => $aiStages[0]->id, 'semester' => 'first'],
            
            // مواد المرحلة الثانية
            ['name' => 'هياكل البيانات', 'code' => 'AI201', 'stage_id' => $aiStages[1]->id, 'semester' => 'first'],
            ['name' => 'البرمجة كائنية التوجه (OOP)', 'code' => 'AI202', 'stage_id' => $aiStages[1]->id, 'semester' => 'second'],
            
            // مواد المرحلة الثالثة
            ['name' => 'أساسيات الذكاء الاصطناعي', 'code' => 'AI301', 'stage_id' => $aiStages[2]->id, 'semester' => 'first'],
            ['name' => 'تعلم الآلة (Machine Learning)', 'code' => 'AI302', 'stage_id' => $aiStages[2]->id, 'semester' => 'second'],
            
            // مواد المرحلة الرابعة
            ['name' => 'التعلم العميق (Deep Learning)', 'code' => 'AI401', 'stage_id' => $aiStages[3]->id, 'semester' => 'first'],
            ['name' => 'الرؤية الحاسوبية (Computer Vision)', 'code' => 'AI402', 'stage_id' => $aiStages[3]->id, 'semester' => 'second'],
        ];

        foreach ($aiSubjects as $subject) {
            Subject::create([
                'name' => $subject['name'],
                'code' => $subject['code'],
                // 'teacher_name' => 'أستاذ المادة',
                'department_id' => $aiDept->id,
                'stage_id' => $subject['stage_id'],
                'semester' => $subject['semester'],
                'units' => 3,
                'is_active' => true,
            ]);
        }

        // نموذج لمواد قسم تقنيات الحاسوب (المرحلة الأولى فقط للتجربة)
        Subject::create([
            'name' => 'التصميم المنطقي (Logic Design)',
            'code' => 'CE101',
            // 'teacher_name' => 'م. حسن',
            'department_id' => $ceDept->id,
            'stage_id' => $ceStages[0]->id,
            'semester' => 'first',
            'units' => 4,
            'is_active' => true,
        ]);
    }
}
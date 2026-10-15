<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Student extends Model
{
    use HasFactory;

    // اسم الجدول الفعلي في قاعدة بيانات بايثون
    protected $table = 'students';

    // الحقول المسموح بتعديلها عبر لوحة التحكم (CRUD)
    protected $fillable = [
        'name',
        'is_default',
        'university_id',
        'department_id',
        'stage_id',
        'study_type',
    ];

    protected $casts = [
        'is_default' => 'boolean',
    ];

    /**
     * العلاقة: الطالب ينتمي إلى قسم علمي واحد
     */
    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    /**
     * العلاقة: الطالب ينتمي إلى مرحلة دراسية واحدة
     */
    public function stage()
    {
        return $this->belongsTo(Stage::class, 'stage_id');
    }

    // العلاقة مع جدول بصمات الوجوه (Face Samples) الموجود في قاعدة بيانات بايثون
    public function faceSamples()
    {
        return $this->hasMany(FaceSample::class, 'student_id');
    }
}

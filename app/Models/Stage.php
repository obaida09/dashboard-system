<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Stage extends Model
{
    use HasFactory;

    protected $table = 'stages';

    protected $fillable = [
        'name',
        'level',
        'group_name',
        'department_id',
        'academic_year',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    // العلاقة: المرحلة تنتمي إلى قسم علمي (اختياري)
    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    // العلاقة: المرحلة تضم العديد من الطلاب
    public function students()
    {
        return $this->hasMany(Student::class, 'stage_id');
    }
}
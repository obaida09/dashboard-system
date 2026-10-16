<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Subject extends Model
{
    use HasFactory;

    protected $table = 'subjects';

    protected $fillable = [
        'name',
        'code',
        'instructor_name',
        'department_id',
        'stage_id',
        'semester',
        'study_type',
        'units',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    // العلاقة: المادة تتبع لقسم علمي
    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    // العلاقة: المادة تتبع لمرحلة دراسية
    public function stage()
    {
        return $this->belongsTo(Stage::class, 'stage_id');
    }
}
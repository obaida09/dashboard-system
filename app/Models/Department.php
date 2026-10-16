<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Department extends Model
{
    use HasFactory;

    protected $table = 'departments';

    protected $fillable = [
        'name',
        'code',
        'head_of_department',
        'description',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * العلاقة: القسم يضم عدة مراحل دراسية
     */
    public function stages()
    {
        return $this->hasMany(Stage::class, 'department_id');
    }

    public function subjects()
    {
        return $this->hasMany(Subject::class, 'department_id');
    }

    // العلاقة: القسم الواحد يضم العديد من الطلاب
    public function students()
    {
        return $this->hasMany(Student::class, 'department_id');
    }
}

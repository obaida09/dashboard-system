<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FaceSample extends Model
{
    use HasFactory;

    protected $table = 'face_samples';

    // تعطيل updated_at لأن سكربت بايثون يسجل created_at فقط
    const UPDATED_AT = null;

    protected $fillable = [
        'student_id',
        'embedding',
        'image_path',
        'level',
        'face_width',
        'created_at',
    ];

    // إخفاء البصمة الثنائية من التحويل النصي لتسريع الاستعلامات
    protected $hidden = [
        'embedding',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    /**
     * العلاقة: البصمة تنتمي إلى طالب واحد
     */
    public function student()
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    /**
     * اسم مستوى المسافة باللغة العربية
     */
    public function getLevelArAttribute(): string
    {
        return match ($this->level) {
            'near'   => 'قريب',
            'medium' => 'متوسط',
            'far'    => 'بعيد',
            default  => $this->level,
        };
    }
}
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    use HasFactory;

    protected $table = 'attendances';

    protected $fillable = [
        'lecture_id',
        'student_id',
        'status',
        'first_seen_at',
        'last_seen_at',
        'total_minutes',
        'similarity_score',
        'recorded_by',
    ];

    protected $casts = [
        'first_seen_at' => 'datetime',
        'last_seen_at'  => 'datetime',
    ];

    public function lecture()
    {
        return $this->belongsTo(Lecture::class, 'lecture_id');
    }

    public function student()
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    /**
     * ترجمة حالة الحضور للغة العربية
     */
    public function getStatusArAttribute(): string
    {
        return match ($this->status) {
            'present'    => 'حاضر',
            'late'       => 'متأخر',
            'absent'     => 'غائب',
            'excused'    => 'مجاز',
            'left_early' => 'مغادرة مبكرة (تسرب)',
            default      => $this->status,
        };
    }
}
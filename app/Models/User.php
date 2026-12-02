<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',          // يُبقى للتوافق المرحلي مع البيانات القديمة
        'department_id', // القسم التابع له
        'is_active',     // حالة تفعيل الحساب
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    // علاقة المستخدم بالقسم العلمي
    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    // المواد الدراسية المسندة للتدريسي
    public function subjects()
    {
        return $this->belongsToMany(Subject::class, 'subject_user')->withTimestamps();
    }

    // المحاضرات التي أنشأها أو يدرّسها المستخدم
    public function lectures()
    {
        return $this->hasMany(Lecture::class, 'user_id');
    }

    // دوال مساعدة للتحقق من الأدوار (مربوطة بـ Spatie)
    public function isAdmin(): bool
    {
        return $this->hasRole('admin');
    }

    public function isCoordinator(): bool
    {
        return $this->hasRole('coordinator');
    }

    public function isHead(): bool
    {
        return $this->hasRole(['coordinator', 'department_head']);
    }

    public function isRapporteur(): bool
    {
        return $this->hasRole(['coordinator', 'rapporteur']);
    }

    public function isTeacher(): bool
    {
        return $this->hasRole(['lecturer', 'teacher']);
    }

    public function isOperator(): bool
    {
        return $this->hasRole('operator');
    }
}
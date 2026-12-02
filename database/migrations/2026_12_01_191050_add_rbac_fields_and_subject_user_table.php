<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. إضافة حالة تفعيل الحساب للمستخدمين
        if (! Schema::hasColumn('users', 'is_active')) {
            Schema::table('users', function (Blueprint $table) {
                $table->boolean('is_active')->default(true)->after('department_id');
            });
        }

        // 2. جدول ربط التدريسيين بالمواد الدراسية
        if (! Schema::hasTable('subject_user')) {
            Schema::create('subject_user', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['user_id', 'subject_id']);
            });
        }

        // 3. ربط المحاضرة بحساب التدريسي
        if (! Schema::hasColumn('lectures', 'user_id')) {
            Schema::table('lectures', function (Blueprint $table) {
                $table->foreignId('user_id')
                    ->nullable()
                    ->after('classroom_id')
                    ->constrained('users')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('lectures', 'user_id')) {
            Schema::table('lectures', function (Blueprint $table) {
                $table->dropConstrainedForeignId('user_id');
            });
        }

        Schema::dropIfExists('subject_user');

        if (Schema::hasColumn('users', 'is_active')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('is_active');
            });
        }
    }
};
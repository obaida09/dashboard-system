<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lectures', function (Blueprint $table) {
            $table->id();
            $table->string('title')->nullable(); // عنوان أو موضوع المحاضرة (مثال: الأسبوع الأول - مقدمة)
            $table->foreignId('subject_id')->constrained('subjects')->onDelete('cascade');
            $table->foreignId('department_id')->constrained('departments')->onDelete('cascade');
            $table->foreignId('stage_id')->constrained('stages')->onDelete('cascade');
            $table->string('teacher_name')->nullable(); // اسم التدريسي المحاضر
           $table->foreignId('classroom_id')->nullable()->constrained('classrooms')->onDelete('set null'); 
            $table->string('study_type')->default('morning'); // morning, evening
            $table->unsignedTinyInteger('grace_period_minutes')->default(15); // فترة السماح قبل احتساب الطالب متأخراً (بالدقائق)
            $table->string('status')->default('scheduled'); // scheduled (مجدولة), running (جارية الآن), completed (منتهية)
            $table->timestamp('started_at')->nullable(); // وقت بدء المحاضرة الفعلي (عند ضغط زر البدء)
            $table->timestamp('ended_at')->nullable(); // وقت إنهاء المحاضرة الفعلي
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lectures');
    }
};
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lecture_id')->constrained('lectures')->onDelete('cascade');
            $table->foreignId('student_id')->constrained('students')->onDelete('cascade');
            $table->string('status')->default('absent'); // present (حاضر), late (متأخر), absent (غائب), excused (مجاز), left_early (متسرب)
            $table->timestamp('first_seen_at')->nullable(); // لحظة دخول الطالب للقاعة (أول رصد للكاميرا)
            $table->timestamp('last_seen_at')->nullable(); // آخر لحظة رصدته فيها الكاميرا داخل القاعة
            $table->unsignedInteger('total_minutes')->default(0); // مدة بقاء الطالب الفعلي بالدقائق
            $table->float('similarity_score')->nullable(); // أعلى نسبة تطابق للوجه (Cosine Similarity)
            $table->string('recorded_by')->default('ai_camera'); // ai_camera (تلقائي بالكاميرا) أو manual (تعديل يدوي من التدريسي)
            $table->timestamps();

            // منع تكرار نفس الطالب في نفس المحاضرة
            $table->unique(['lecture_id', 'student_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};

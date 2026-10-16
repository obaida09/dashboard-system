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
        Schema::create('face_samples', function (Blueprint $table) {
           $table->id();
                $table->foreignId('student_id')->constrained('students')->onDelete('cascade');
                $table->binary('embedding'); // مصفوفة البصمة 512 float32 (BLOB)
                $table->string('image_path'); // المسار النسبي لصورة الوجه
                $table->string('level'); // near, medium, far
                $table->integer('face_width'); // عرض الوجه بالبكسل
                $table->timestamp('created_at')->useCurrent();
                $table->timestamp('updated_at')->nullable();
                $table->index('student_id', 'idx_samples_student');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('face_samples');
    }
};

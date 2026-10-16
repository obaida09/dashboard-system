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
        Schema::create('subjects', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // اسم المادة (مثال: تعلم الآلة / برمجة بايثون)
            $table->string('code')->unique()->nullable(); // رمز المادة (مثال: AI-102)
            $table->string('instructor_name')->nullable(); // اسم أستاذ المادة
            $table->unsignedBigInteger('department_id')->nullable(); // القسم العلمي
            $table->unsignedBigInteger('stage_id')->nullable(); // المرحلة الدراسية
            $table->string('semester')->default('first'); // الفصل: first, second, annual
            $table->string('study_type')->default('both'); // طبيعة المادة: theoretical (نظري), practical (عملي), both (نظري وعملي)
            $table->unsignedTinyInteger('units')->default(3); // عدد الوحدات الدراسية
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subjects');
    }
};

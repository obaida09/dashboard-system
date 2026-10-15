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
        Schema::create('stages', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // اسم المرحلة (مثال: المرحلة الأولى)
            $table->unsignedTinyInteger('level')->default(1); // المستوى الرقمي (1, 2, 3, 4) للترتيب
            $table->string('group_name')->nullable(); // الشعبة أو الكروب (مثال: شعبة A أو عام)
            $table->unsignedBigInteger('department_id')->nullable(); // القسم التابع له (أو فارغ إذا كانت مرحلة عامة لكل الأقسام)
            $table->string('academic_year')->default('2025-2026')->nullable(); // السنة الدراسية
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stages');
    }
};

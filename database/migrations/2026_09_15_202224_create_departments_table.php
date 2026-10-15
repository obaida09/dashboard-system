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
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // اسم القسم (مثل: هندسة الذكاء الاصطناعي)
            $table->string('code')->unique()->nullable(); // رمز القسم المختصر (مثل: AI-ENG)
            $table->string('head_of_department')->nullable(); // اسم رئيس القسم أو المقرر
            $table->text('description')->nullable(); // نبذة أو ملاحظات عن القسم
            $table->boolean('is_active')->default(true); // حالة القسم (فعّال / غير فعّال)
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('departments');
    }
};

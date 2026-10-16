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
        Schema::create('classrooms', function (Blueprint $table) {
           $table->id();
            $table->string('name'); // اسم القاعة (مثال: قاعة الذكاء الاصطناعي 101)
            $table->string('code')->unique()->nullable(); // رمز القاعة (مثال: LAB-AI-1)
            $table->string('camera_url'); // رابط بث الكاميرا الخاص بهذه القاعة (مثل: http://192.168.0.104:8080/video)
            $table->integer('capacity')->nullable(); // سعة القاعة من الطلاب
            $table->boolean('is_active')->default(true); // حالة القاعة
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('classrooms');
    }
};

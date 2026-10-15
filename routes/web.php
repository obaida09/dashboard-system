<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Dashboard\DepartmentController;
use App\Http\Controllers\Dashboard\StageController;
use App\Http\Controllers\Dashboard\StudentController;

Route::get('/', function () {
    return view('welcome');
});


// مسارات لوحة التحكم (تكون مجمعة وتحت مسار يبدأ بـ dashboard)
Route::prefix('dashboard')->name('dashboard.')->group(function () {
    
// توجيه الصفحة الرئيسية للداشبورد حالياً إلى صفحة الطلاب والإحصائيات
    Route::get('/', [StudentController::class, 'index'])->name('index');

    // مسارات إدارة الأقسام العلمية
    Route::resource('departments', DepartmentController::class);
    Route::resource('stages', StageController::class);
    // مسارات إدارة الطلاب الكاملة (CRUD)
    Route::resource('students', StudentController::class);
});

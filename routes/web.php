<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Dashboard\DepartmentController;
use App\Http\Controllers\Dashboard\StageController;
use App\Http\Controllers\Dashboard\SubjectController;
use App\Http\Controllers\Dashboard\StudentController;
use App\Http\Controllers\Dashboard\FaceSampleController;
use App\Http\Controllers\Dashboard\LectureController;
use App\Http\Controllers\Dashboard\ClassroomController;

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
    // داخل مجموعة dashboard:
    Route::resource('subjects', SubjectController::class);
    // مسارات إدارة الطلاب الكاملة (CRUD)
    Route::resource('students', StudentController::class);

    // داخل مجموعة dashboard:
    Route::get('face-samples', [FaceSampleController::class, 'index'])->name('face-samples.index');
    Route::get('face-samples/{faceSample}/image', [FaceSampleController::class, 'image'])->name('face-samples.image');
    Route::post('face-samples/merge', [FaceSampleController::class, 'merge'])->name('face-samples.merge');
    Route::delete('face-samples/{faceSample}', [FaceSampleController::class, 'destroy'])->name('face-samples.destroy');

    // مسارات إدارة المحاضرات
    Route::resource('lectures', LectureController::class)->except(['edit', 'update']);
    Route::post('lectures/{lecture}/start', [LectureController::class, 'start'])->name('lectures.start');
    Route::post('lectures/{lecture}/end', [LectureController::class, 'end'])->name('lectures.end');
    Route::patch('lectures/{lecture}/attendances/{attendance}', [LectureController::class, 'updateAttendance'])->name('lectures.attendance.update');

    // 7. إدارة القاعات وكاميرات البث (تمت الإضافة)
    Route::resource('classrooms', ClassroomController::class);









    // مسار API لجلب المراحل الدراسية بناءً على القسم المحدد (يُستخدم في واجهة المستخدم الديناميكية)
    Route::get('api/departments/{department}/stages', [StageController::class, 'getByDepartment'])->name('api.department.stages');
});

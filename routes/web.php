<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Dashboard\StudentController;
use App\Http\Controllers\Dashboard\DepartmentController;
use App\Http\Controllers\Dashboard\StageController;
use App\Http\Controllers\Dashboard\SubjectController;
use App\Http\Controllers\Dashboard\LectureController;
use App\Http\Controllers\Dashboard\FaceSampleController;
use App\Http\Controllers\Dashboard\ClassroomController;
use App\Http\Controllers\Dashboard\DashboardController;

// 1. التوجيه للصفحة الرئيسية (تحويلها للوحة التحكم مباشرة)
Route::get('/', function () {
    return redirect()->route('dashboard.index');
});

// 2. مسارات لوحة التحكم (محمية بتسجيل الدخول auth)
Route::prefix('dashboard')
    ->name('dashboard.')
    ->middleware(['auth'])
    ->group(function () {
        
        // الصفحة الرئيسية للإحصائيات
        Route::get('/', [DashboardController::class, 'index'])->name('index');

        // تقارير الغيابات والإنذارات
        Route::get('reports', [DashboardController::class, 'reports'])->name('reports.index');

        // إدارة الطلاب
        Route::resource('students', StudentController::class);

        // إدارة الأقسام العلمية
        Route::resource('departments', DepartmentController::class);

        // مسار جلب المراحل ديناميكياً للقسم (AJAX / Alpine)
        Route::get('api/departments/{department}/stages', [StageController::class, 'getByDepartment'])->name('api.department.stages');

        // إدارة المراحل والشعب
        Route::resource('stages', StageController::class);

        // إدارة المواد الدراسية
        Route::resource('subjects', SubjectController::class);

        // إدارة المحاضرات والحضور الحي
        Route::resource('lectures', LectureController::class)->except(['edit', 'update']);
        Route::post('lectures/{lecture}/start', [LectureController::class, 'start'])->name('lectures.start');
        Route::post('lectures/{lecture}/end', [LectureController::class, 'end'])->name('lectures.end');
        Route::patch('lectures/{lecture}/attendances/{attendance}', [LectureController::class, 'updateAttendance'])->name('lectures.attendance.update');

        // معرض بصمات الوجوه والدمج
        Route::get('face-samples', [FaceSampleController::class, 'index'])->name('face-samples.index');
        Route::get('face-samples/{faceSample}/image', [FaceSampleController::class, 'image'])->name('face-samples.image');
        Route::post('face-samples/merge', [FaceSampleController::class, 'merge'])->name('face-samples.merge');
        Route::delete('face-samples/{faceSample}', [FaceSampleController::class, 'destroy'])->name('face-samples.destroy');

        // إدارة القاعات وكاميرات البث
        Route::resource('classrooms', ClassroomController::class);

        Route::get('lectures/{lecture}/live-updates', [LectureController::class, 'liveUpdates'])->name('lectures.live-updates');
    
    
        Route::post('/ai-engine/kill-python', [LectureController::class, 'killPythonProcesses'])
        ->name('ai.kill-python');

        Route::get('/ai-stream/status', [LectureController::class, 'streamStatus'])
        ->name('ai.stream.status');
    
        });

// 3. مسارات المصادقة الافتراضية (تسجيل الدخول، الخروج، كلمة المرور)
require __DIR__.'/auth.php';
<?php

use App\Http\Controllers\Dashboard\ClassroomController;
use App\Http\Controllers\Dashboard\DashboardController;
use App\Http\Controllers\Dashboard\DepartmentController;
use App\Http\Controllers\Dashboard\FaceSampleController;
use App\Http\Controllers\Dashboard\LectureController;
use App\Http\Controllers\Dashboard\RoleController;
use App\Http\Controllers\Dashboard\StageController;
use App\Http\Controllers\Dashboard\StudentController;
use App\Http\Controllers\Dashboard\SubjectController;
use App\Http\Controllers\Dashboard\UserController;
use Illuminate\Support\Facades\Route;

// 1. التوجيه للصفحة الرئيسية (تحويلها للوحة التحكم مباشرة)
Route::get('/', function () {
    return redirect()->route('dashboard.index');
});

// 2. مسارات لوحة التحكم (محمية بتسجيل الدخول + تفعيل الحساب)
Route::prefix('dashboard')
    ->name('dashboard.')
    ->middleware(['auth', 'active'])
    ->group(function () {

        // الصفحة الرئيسية للإحصائيات (متاحة لجميع الحسابات النشطة)
        Route::get('/', [DashboardController::class, 'index'])->name('index');

        // مسار جلب المراحل ديناميكياً للقسم (تستخدمه نماذج الطلاب والمحاضرات)
        Route::get('api/departments/{department}/stages', [StageController::class, 'getByDepartment'])
            ->name('api.department.stages');

        // ---------------------------------------------------------------------
        // الأدوار والصلاحيات
        // ---------------------------------------------------------------------
        Route::middleware('permission:roles.view')->group(function () {
            Route::get('roles', [RoleController::class, 'index'])->name('roles.index');
        });
        Route::middleware('permission:roles.manage')->group(function () {
            Route::get('roles/create', [RoleController::class, 'create'])->name('roles.create');
            Route::post('roles', [RoleController::class, 'store'])->name('roles.store');
            Route::get('roles/{role}/edit', [RoleController::class, 'edit'])->name('roles.edit');
            Route::put('roles/{role}', [RoleController::class, 'update'])->name('roles.update');
            Route::patch('roles/{role}', [RoleController::class, 'update']);
            Route::delete('roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');
        });

        // ---------------------------------------------------------------------
        // المستخدمون
        // ---------------------------------------------------------------------
        Route::get('users', [UserController::class, 'index'])
            ->middleware('permission:users.view')
            ->name('users.index');
        Route::middleware('permission:users.create')->group(function () {
            Route::get('users/create', [UserController::class, 'create'])->name('users.create');
            Route::post('users', [UserController::class, 'store'])->name('users.store');
        });
        Route::middleware('permission:users.edit')->group(function () {
            Route::get('users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
            Route::put('users/{user}', [UserController::class, 'update'])->name('users.update');
            Route::patch('users/{user}', [UserController::class, 'update']);
            Route::patch('users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggle-status');
        });
        Route::delete('users/{user}', [UserController::class, 'destroy'])
            ->middleware('permission:users.delete')
            ->name('users.destroy');

        // ---------------------------------------------------------------------
        // التقارير
        // ---------------------------------------------------------------------
        Route::get('reports', [DashboardController::class, 'reports'])
            ->middleware('permission:reports.view')
            ->name('reports.index');

        // ---------------------------------------------------------------------
        // الطلاب
        // ---------------------------------------------------------------------
        Route::middleware('permission:students.create')->group(function () {
            Route::get('students/create', [StudentController::class, 'create'])->name('students.create');
            Route::post('students', [StudentController::class, 'store'])->name('students.store');
        });
        Route::middleware('permission:students.edit')->group(function () {
            Route::get('students/{student}/edit', [StudentController::class, 'edit'])->name('students.edit');
            Route::put('students/{student}', [StudentController::class, 'update'])->name('students.update');
            Route::patch('students/{student}', [StudentController::class, 'update']);
        });
        Route::delete('students/{student}', [StudentController::class, 'destroy'])
            ->middleware('permission:students.delete')
            ->name('students.destroy');
        Route::middleware('permission:students.view')->group(function () {
            Route::get('students', [StudentController::class, 'index'])->name('students.index');
            Route::get('students/{student}', [StudentController::class, 'show'])->name('students.show');
        });

        // ---------------------------------------------------------------------
        // الأقسام العلمية
        // ---------------------------------------------------------------------
        Route::middleware('permission:departments.manage')->group(function () {
            Route::get('departments/create', [DepartmentController::class, 'create'])->name('departments.create');
            Route::post('departments', [DepartmentController::class, 'store'])->name('departments.store');
            Route::get('departments/{department}/edit', [DepartmentController::class, 'edit'])->name('departments.edit');
            Route::put('departments/{department}', [DepartmentController::class, 'update'])->name('departments.update');
            Route::patch('departments/{department}', [DepartmentController::class, 'update']);
            Route::delete('departments/{department}', [DepartmentController::class, 'destroy'])->name('departments.destroy');
        });
        Route::middleware('permission:departments.view')->group(function () {
            Route::get('departments', [DepartmentController::class, 'index'])->name('departments.index');
            Route::get('departments/{department}', [DepartmentController::class, 'show'])->name('departments.show');
        });

        // ---------------------------------------------------------------------
        // المراحل والشعب
        // ---------------------------------------------------------------------
        Route::middleware('permission:stages.manage')->group(function () {
            Route::get('stages/create', [StageController::class, 'create'])->name('stages.create');
            Route::post('stages', [StageController::class, 'store'])->name('stages.store');
            Route::get('stages/{stage}/edit', [StageController::class, 'edit'])->name('stages.edit');
            Route::put('stages/{stage}', [StageController::class, 'update'])->name('stages.update');
            Route::patch('stages/{stage}', [StageController::class, 'update']);
            Route::delete('stages/{stage}', [StageController::class, 'destroy'])->name('stages.destroy');
        });
        Route::middleware('permission:stages.view')->group(function () {
            Route::get('stages', [StageController::class, 'index'])->name('stages.index');
            Route::get('stages/{stage}', [StageController::class, 'show'])->name('stages.show');
        });

        // ---------------------------------------------------------------------
        // المواد الدراسية
        // ---------------------------------------------------------------------
        Route::middleware('permission:subjects.manage')->group(function () {
            Route::get('subjects/create', [SubjectController::class, 'create'])->name('subjects.create');
            Route::post('subjects', [SubjectController::class, 'store'])->name('subjects.store');
            Route::get('subjects/{subject}/edit', [SubjectController::class, 'edit'])->name('subjects.edit');
            Route::put('subjects/{subject}', [SubjectController::class, 'update'])->name('subjects.update');
            Route::patch('subjects/{subject}', [SubjectController::class, 'update']);
            Route::delete('subjects/{subject}', [SubjectController::class, 'destroy'])->name('subjects.destroy');
        });
        Route::middleware('permission:subjects.view')->group(function () {
            Route::get('subjects', [SubjectController::class, 'index'])->name('subjects.index');
            Route::get('subjects/{subject}', [SubjectController::class, 'show'])->name('subjects.show');
        });

        // ---------------------------------------------------------------------
        // المحاضرات والحضور الحي
        // ---------------------------------------------------------------------
        Route::middleware('permission:lectures.create')->group(function () {
            Route::get('lectures/create', [LectureController::class, 'create'])->name('lectures.create');
            Route::post('lectures', [LectureController::class, 'store'])->name('lectures.store');
        });
        Route::post('lectures/{lecture}/start', [LectureController::class, 'start'])
            ->middleware('permission:lectures.start')
            ->name('lectures.start');
        Route::post('lectures/{lecture}/end', [LectureController::class, 'end'])
            ->middleware('permission:lectures.end')
            ->name('lectures.end');
        Route::patch('lectures/{lecture}/attendances/{attendance}', [LectureController::class, 'updateAttendance'])
            ->middleware('permission:attendances.update')
            ->name('lectures.attendance.update');
        Route::delete('lectures/{lecture}', [LectureController::class, 'destroy'])
            ->middleware('permission:lectures.delete')
            ->name('lectures.destroy');
        Route::middleware('permission:lectures.view')->group(function () {
            Route::get('lectures', [LectureController::class, 'index'])->name('lectures.index');
            Route::get('lectures/{lecture}', [LectureController::class, 'show'])->name('lectures.show');
            Route::get('lectures/{lecture}/live-updates', [LectureController::class, 'liveUpdates'])->name('lectures.live-updates');
        });

        // ---------------------------------------------------------------------
        // معرض بصمات الوجوه والدمج
        // ---------------------------------------------------------------------
        Route::middleware('permission:face_samples.view')->group(function () {
            Route::get('face-samples', [FaceSampleController::class, 'index'])->name('face-samples.index');
            Route::get('face-samples/{faceSample}/image', [FaceSampleController::class, 'image'])->name('face-samples.image');
        });
        Route::middleware('permission:face_samples.delete')->group(function () {
            Route::post('face-samples/merge', [FaceSampleController::class, 'merge'])->name('face-samples.merge');
            Route::delete('face-samples/{faceSample}', [FaceSampleController::class, 'destroy'])->name('face-samples.destroy');
        });

        // ---------------------------------------------------------------------
        // القاعات وكاميرات البث
        // ---------------------------------------------------------------------
        Route::middleware('permission:classrooms.manage')->group(function () {
            Route::get('classrooms/create', [ClassroomController::class, 'create'])->name('classrooms.create');
            Route::post('classrooms', [ClassroomController::class, 'store'])->name('classrooms.store');
            Route::get('classrooms/{classroom}/edit', [ClassroomController::class, 'edit'])->name('classrooms.edit');
            Route::put('classrooms/{classroom}', [ClassroomController::class, 'update'])->name('classrooms.update');
            Route::patch('classrooms/{classroom}', [ClassroomController::class, 'update']);
            Route::delete('classrooms/{classroom}', [ClassroomController::class, 'destroy'])->name('classrooms.destroy');
        });
        Route::middleware('permission:classrooms.view')->group(function () {
            Route::get('classrooms', [ClassroomController::class, 'index'])->name('classrooms.index');
            Route::get('classrooms/{classroom}', [ClassroomController::class, 'show'])->name('classrooms.show');
        });

        // ---------------------------------------------------------------------
        // محرك الذكاء الاصطناعي وفحص البث
        // ---------------------------------------------------------------------
        Route::post('ai-engine/kill-python', [LectureController::class, 'killPythonProcesses'])
            ->middleware('permission:ai_engine.manage')
            ->name('ai.kill-python');

        Route::get('ai-stream/status', [LectureController::class, 'streamStatus'])
            ->middleware('permission:lectures.view|ai_engine.manage')
            ->name('ai.stream.status');
    });

// 3. مسارات المصادقة الافتراضية
require __DIR__.'/auth.php';
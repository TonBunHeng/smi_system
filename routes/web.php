<?php

use App\Http\Controllers\Academic\AcademicYearController;
use App\Http\Controllers\Academic\CohortController;
use App\Http\Controllers\Academic\DepartmentController;
use App\Http\Controllers\Academic\MajorController;
use App\Http\Controllers\Academic\StudentGroupController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\Assessment\CriterionController;
use App\Http\Controllers\Assessment\ResultController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\ProgramController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SupervisorAssignmentController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

require __DIR__.'/portal.php';

Route::get('/', [DashboardController::class, 'index'])->middleware(['auth', 'active.role:admin,supervisor,intern'])->name('dashboard');

Route::middleware('guest')->group(function () {
    Route::view('login', 'auth.login')->name('login');
    Route::post('login', [SessionController::class, 'store'])->middleware('throttle:10,1')->name('login.store');
});

Route::post('logout', [SessionController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'active.role:admin'])->group(function () {

    Route::middleware('permission:companies')->group(function () {
        Route::post('companies/{company}/suspend', [CompanyController::class, 'suspend'])->name('companies.suspend');
        Route::resource('companies', CompanyController::class)->except(['create', 'edit']);
    });

    Route::middleware('permission:programs')->group(function () {
        Route::resource('programs', ProgramController::class);
    });

    Route::middleware('permission:registrations')->group(function () {
        Route::get('applications', [ApplicationController::class, 'index'])->name('registrations.applications');
        Route::post('applications/{registration}/review', [ApplicationController::class, 'review'])->name('registrations.applications.review');
        Route::post('applications/{registration}/approve', [ApplicationController::class, 'approve'])->name('registrations.applications.approve');
        Route::post('applications/{registration}/reject', [ApplicationController::class, 'reject'])->name('registrations.applications.reject');
        Route::post('applications/{registration}/cancel', [ApplicationController::class, 'cancel'])->name('registrations.applications.cancel');
        Route::get('supervisor-assignments', [SupervisorAssignmentController::class, 'index'])->name('supervisor-assignments.index');
        Route::post('supervisor-assignments', [SupervisorAssignmentController::class, 'store'])->name('supervisor-assignments.store');
        Route::post('registrations/{user}/approve', [RegistrationController::class, 'approve'])->name('registrations.approve');
        Route::post('registrations/{user}/reject', [RegistrationController::class, 'reject'])->name('registrations.reject');
        Route::resource('registrations', RegistrationController::class)->only(['index', 'show', 'update', 'destroy']);
    });

    Route::middleware('permission:evaluations')->group(function () {
        Route::resource('criteria', CriterionController::class)->except(['create', 'show'])->parameters(['criteria' => 'criterion']);
        Route::get('results', [ResultController::class, 'index'])->name('results.index');
    });

    Route::middleware('permission:users')->group(function () {
        Route::post('users/{user}/suspend', [UserController::class, 'suspend'])->name('users.suspend');
        Route::resource('users', UserController::class);
    });

    Route::middleware('permission:reports')->group(function () {
        Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('reports/export', [ReportController::class, 'export'])->name('reports.export');
        Route::post('reports/{report}/approve', [ReportController::class, 'approve'])->name('reports.approve');
        Route::post('reports/{report}/reject', [ReportController::class, 'reject'])->name('reports.reject');
    });

    // Academic management
    Route::middleware('permission:academics')->group(function () {
        Route::resource('academic-years', AcademicYearController::class)->except(['create', 'show']);
        Route::resource('departments', DepartmentController::class)->except(['create', 'show']);
        Route::resource('majors', MajorController::class)->except(['create', 'show']);
        Route::resource('academics', CohortController::class)->except(['create', 'show'])->parameters(['academics' => 'cohort']);
        Route::get('student-groups', [StudentGroupController::class, 'index'])->name('student-groups.index');
        Route::get('student-groups/{cohort}', [StudentGroupController::class, 'show'])->name('student-groups.show');
        Route::post('student-groups/{cohort}/members', [StudentGroupController::class, 'add'])->name('student-groups.add');
        Route::delete('student-groups/{cohort}/members/{student}', [StudentGroupController::class, 'remove'])->name('student-groups.remove');
    });

    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.readAll');
    Route::post('notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');
    Route::resource('announcements', AnnouncementController::class)->except(['create', 'show'])->middleware('permission:communication');
});

// System administration is reserved for the Super Admin.
Route::middleware(['auth', 'active.role:super_admin'])->group(function () {
    Route::get('settings', [SettingController::class, 'index'])->name('settings.index');
    Route::post('settings', [SettingController::class, 'update'])->name('settings.update');
    Route::post('settings/reset', [SettingController::class, 'reset'])->name('settings.reset');
    Route::get('permissions', [PermissionController::class, 'index'])->name('permissions.index');
    Route::post('permissions', [PermissionController::class, 'update'])->name('permissions.update');
    Route::get('backups', [BackupController::class, 'index'])->name('backups.index');
    Route::post('backups', [BackupController::class, 'store'])->middleware('throttle:6,1')->name('backups.store');
    Route::get('backups/{name}', [BackupController::class, 'download'])->name('backups.download');
    Route::delete('backups/{name}', [BackupController::class, 'destroy'])->name('backups.destroy');
    Route::post('deleted/{type}/{id}/restore', [BackupController::class, 'restore'])->whereNumber('id')->name('deleted.restore');
    Route::delete('deleted/documents/{id}', [BackupController::class, 'purge'])->whereNumber('id')->name('deleted.purge');
});

<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\ActivityController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\AssignmentController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\MyApplicationController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PortalReportController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProgressController;
use App\Http\Controllers\ReportCenterController;
use App\Http\Controllers\ResourceController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\StatisticsController;
use App\Http\Controllers\WorkController;
use Illuminate\Support\Facades\Route;

Route::post('preferences', [AccountController::class, 'preferences'])->name('preferences');
Route::middleware('guest')->group(function () {
    Route::view('portal/register', 'auth.register')->name('portal.register');
    Route::post('portal/register', [AccountController::class, 'register'])->middleware('throttle:10,1');
    Route::view('portal/login', 'auth.login', ['portal' => true])->name('portal.login');
    Route::post('portal/login', [SessionController::class, 'store'])->middleware('throttle:10,1')->name('portal.signin');
    Route::view('forgot-password', 'auth.password')->name('password.request');
    Route::post('forgot-password', [AccountController::class, 'forgot'])->middleware('throttle:5,1')->name('password.email');
    Route::view('reset-password/{token}', 'auth.password')->name('password.reset');
    Route::post('reset-password', [AccountController::class, 'reset'])->middleware('throttle:5,1')->name('password.update');
});
Route::get('verify/{serial?}', [ResourceController::class, 'verify'])->middleware('throttle:30,1')->name('certificates.verify');
Route::get('verify-email/{id}/{hash}', [AccountController::class, 'verify'])->middleware(['signed', 'throttle:10,1'])->name('verification.verify');

Route::middleware(['auth', 'active.role:admin'])->group(function () {
    Route::get('assignments', [AssignmentController::class, 'index'])->middleware('permission:registrations,view')->name('assignments.index');
    Route::post('assignments', [AssignmentController::class, 'assign'])->middleware('permission:registrations,edit')->name('assignments.store');
    Route::post('certificates/{certificate}/revoke', [ResourceController::class, 'revoke'])->middleware('permission:certificates,edit')->name('certificates.revoke');
    Route::post('attendance/records', [AttendanceController::class, 'store'])->middleware('permission:attendance,create')->name('attendance.store');
    Route::post('assignments/{placement}/cancel', [AssignmentController::class, 'cancel'])->middleware('permission:registrations,edit')->name('assignments.cancel');
    Route::post('assignments/{placement}/complete', [AssignmentController::class, 'complete'])->middleware(['permission:registrations,edit', 'permission:certificates,create'])->name('assignments.complete');
    Route::get('analytics', [StatisticsController::class, 'internships'])->middleware('permission:analytics,view')->name('analytics.index');
    Route::get('statistics', [StatisticsController::class, 'system'])->middleware('permission:analytics,view')->name('statistics.index');
    Route::get('institutional-reports', [ReportCenterController::class, 'index'])->middleware('permission:analytics,view')->name('institutional-reports.index');
    Route::get('institutional-reports/{report}/export', [ReportCenterController::class, 'export'])->middleware('permission:analytics,view')->name('institutional-reports.export');
    Route::get('activities', [ActivityController::class, 'index'])->middleware('permission:activity,view')->name('activities.index');
    Route::get('imports', [ImportController::class, 'index'])->middleware('permission:imports,view')->name('imports.index');
    Route::get('imports/{type}', [ImportController::class, 'template'])->middleware('permission:imports,view')->name('imports.template');
    Route::post('imports', [ImportController::class, 'store'])->middleware('permission:imports,create')->name('imports.store');
});

Route::middleware(['auth', 'active.role:admin,supervisor,intern'])->group(function () {
    Route::post('email/verification-notification', [AccountController::class, 'resend'])->middleware('throttle:3,1')->name('verification.send');
    Route::get('report/{report}', [PortalReportController::class, 'show'])->middleware('permission:reports,view')->name('reports.show');
    Route::post('report/{report}/comment', [PortalReportController::class, 'comment'])->middleware(['throttle:30,1', 'permission:reports,view'])->name('reports.comment');
    Route::get('placements/{placement}', [AssignmentController::class, 'show'])->middleware('permission:registrations,view')->name('placements.show');
    Route::get('calendar', [WorkController::class, 'calendar'])->middleware('permission:schedule,view')->name('calendar.index');
    Route::get('evaluations', [WorkController::class, 'evaluations'])->middleware('permission:evaluations,view')->name('evaluations.index');
    Route::get('attendance', [AttendanceController::class, 'index'])->middleware('permission:attendance,view')->name('attendance.index');
    Route::get('documents', [ResourceController::class, 'documents'])->middleware('permission:documents,view')->name('documents.index');
    Route::post('documents', [ResourceController::class, 'upload'])->middleware('permission:documents,create')->name('documents.store');
    Route::get('documents/{document}', [ResourceController::class, 'download'])->middleware('permission:documents,view')->name('documents.download');
    Route::delete('documents/{document}', [ResourceController::class, 'destroy'])->middleware('permission:documents,delete')->name('documents.destroy');
    Route::get('certificates', [ResourceController::class, 'certificates'])->middleware('permission:certificates,view')->name('certificates.index');
    Route::get('certificates/{certificate}', [ResourceController::class, 'print'])->middleware('permission:certificates,view')->name('certificates.print');
    Route::get('profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('profile/settings', [ProfileController::class, 'settings'])->name('profile.settings');
    Route::put('profile/password', [ProfileController::class, 'password'])->middleware('throttle:6,1')->name('profile.password');
    Route::get('messages', [ChatController::class, 'index'])->middleware('permission:communication,view')->name('messages.index');
    Route::get('messages/{contact}', [ChatController::class, 'feed'])->middleware('permission:communication,view')->name('messages.feed');
    Route::post('messages', [ChatController::class, 'send'])->middleware(['throttle:60,1', 'permission:communication,create'])->name('messages.send');
    Route::middleware('active.role:admin,supervisor')->group(function () {
        Route::get('supervisor-reports', [ReportCenterController::class, 'index'])->middleware(['active.role:supervisor', 'permission:analytics,view'])->name('supervisor-reports.index');
        Route::get('supervisor-reports/{report}/export', [ReportCenterController::class, 'export'])->middleware(['active.role:supervisor', 'permission:analytics,view'])->name('supervisor-reports.export');
        Route::get('progress', [ProgressController::class, 'index'])->middleware('permission:registrations,view')->name('progress.index');
        Route::post('calendar', [WorkController::class, 'schedule'])->middleware('permission:schedule,create')->name('calendar.store');
        Route::delete('calendar/{meeting}', [WorkController::class, 'cancel'])->middleware('permission:schedule,delete')->name('calendar.destroy');
        Route::post('evaluations', [WorkController::class, 'grade'])->middleware('permission:evaluations,create')->name('evaluations.store');
        Route::post('documents/{document}/review', [ResourceController::class, 'review'])->middleware('permission:documents,edit')->name('documents.review');
        Route::put('attendance/records/{attendance}', [AttendanceController::class, 'update'])->middleware('permission:attendance,edit')->name('attendance.update');
        Route::get('attendance/{placement}/code', [AttendanceController::class, 'code'])->middleware('permission:attendance,create')->name('attendance.code');
    });
    Route::middleware('active.role:intern')->group(function () {
        Route::get('opportunities', [AssignmentController::class, 'programs'])->middleware('permission:programs,view')->name('opportunities.index');
        Route::post('opportunities/{program}', [AssignmentController::class, 'apply'])->middleware('permission:registrations,create')->name('opportunities.apply');
        Route::post('attendance/{placement}/punch', [AttendanceController::class, 'punch'])->middleware('permission:attendance,create')->name('attendance.punch');
        Route::match(['get', 'post'], 'attendance/{placement}/scan', [AttendanceController::class, 'scan'])->middleware(['signed', 'permission:attendance,create'])->name('attendance.scan');
        Route::post('submissions', [PortalReportController::class, 'submit'])->middleware('permission:reports,create')->name('submissions.store');
        Route::get('my-applications', [MyApplicationController::class, 'index'])->middleware('permission:registrations,view')->name('my-applications.index');
        Route::post('my-applications/{application}/cancel', [MyApplicationController::class, 'cancel'])->name('my-applications.cancel');
        Route::get('profile/cv', [ProfileController::class, 'downloadCv'])->name('profile.cv');
        Route::post('profile/cv', [ProfileController::class, 'uploadCv'])->middleware('throttle:10,1')->name('profile.cv.store');
        Route::delete('profile/cv', [ProfileController::class, 'deleteCv'])->name('profile.cv.destroy');
        Route::post('report/{report}/resubmit', [PortalReportController::class, 'resubmit'])->middleware('permission:reports,edit')->name('reports.resubmit');
    });
    Route::middleware('active.role:supervisor,intern')->group(function () {
        Route::get('portal', [AssignmentController::class, 'index'])->name('portal.index');
        Route::get('submissions', [PortalReportController::class, 'index'])->middleware('permission:reports,view')->name('submissions.index');
        Route::post('submissions/{report}/review', [PortalReportController::class, 'review'])->middleware(['active.role:supervisor', 'permission:reports,edit'])->name('submissions.review');
        Route::get('inbox', [NotificationController::class, 'index'])->name('inbox.index');
        Route::post('inbox/read', [NotificationController::class, 'readAll'])->name('inbox.read');
        Route::post('inbox/{notification}/read', [NotificationController::class, 'read'])->name('inbox.item');
        Route::get('announcements/board', [AnnouncementController::class, 'board'])->name('announcements.board');
    });
});

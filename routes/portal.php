<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AssignmentController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\PortalReportController;
use App\Http\Controllers\ResourceController;
use App\Http\Controllers\SessionController;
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
Route::get('verify-email/{id}/{hash}', [AccountController::class, 'verify'])->middleware(['signed', 'throttle:10,1'])->name('verification.verify');

Route::middleware(['auth', 'active.role:admin'])->group(function () {
    Route::get('academics', [AssignmentController::class, 'academics'])->name('academics.index');
    Route::post('academics', [AssignmentController::class, 'saveCohort'])->name('academics.store');
    Route::put('academics/{cohort}', [AssignmentController::class, 'saveCohort'])->name('academics.update');
    Route::delete('academics/{cohort}', [AssignmentController::class, 'deleteCohort'])->name('academics.destroy');
    Route::get('assignments', [AssignmentController::class, 'index'])->middleware('permission:registrations,view')->name('assignments.index');
    Route::post('assignments', [AssignmentController::class, 'assign'])->middleware('permission:registrations,edit')->name('assignments.store');
    Route::post('assignments/{placement}/complete', [AssignmentController::class, 'complete'])->middleware('permission:registrations,edit')->name('assignments.complete');
    Route::get('analytics', [ResourceController::class, 'analytics'])->middleware('permission:reports,view')->name('analytics.index');
    Route::get('activities', [ResourceController::class, 'activities'])->name('activities.index');
    Route::get('imports', [ImportController::class, 'index'])->name('imports.index');
    Route::get('imports/{type}', [ImportController::class, 'template'])->name('imports.template');
    Route::post('imports', [ImportController::class, 'store'])->name('imports.store');
});

Route::middleware(['auth', 'active.role:admin,supervisor,intern'])->group(function () {
    Route::post('email/verification-notification', [AccountController::class, 'resend'])->middleware('throttle:3,1')->name('verification.send');
    Route::get('calendar', [WorkController::class, 'calendar'])->name('calendar.index');
    Route::get('evaluations', [WorkController::class, 'evaluations'])->name('evaluations.index');
    Route::get('attendance', [AttendanceController::class, 'index'])->name('attendance.index');
    Route::get('documents', [ResourceController::class, 'documents'])->name('documents.index');
    Route::post('documents', [ResourceController::class, 'upload'])->name('documents.store');
    Route::get('documents/{document}', [ResourceController::class, 'download'])->name('documents.download');
    Route::delete('documents/{document}', [ResourceController::class, 'destroy'])->name('documents.destroy');
    Route::get('certificates', [ResourceController::class, 'certificates'])->name('certificates.index');
    Route::get('certificates/{certificate}', [ResourceController::class, 'print'])->name('certificates.print');
    Route::get('messages', [ChatController::class, 'index'])->name('messages.index');
    Route::get('messages/{contact}', [ChatController::class, 'feed'])->name('messages.feed');
    Route::post('messages', [ChatController::class, 'send'])->middleware('throttle:60,1')->name('messages.send');
    Route::middleware('active.role:admin,supervisor')->group(function () {
        Route::post('calendar', [WorkController::class, 'schedule'])->name('calendar.store');
        Route::delete('calendar/{meeting}', [WorkController::class, 'cancel'])->name('calendar.destroy');
        Route::post('evaluations', [WorkController::class, 'grade'])->name('evaluations.store');
        Route::get('attendance/{placement}/code', [AttendanceController::class, 'code'])->name('attendance.code');
    });
    Route::middleware('active.role:intern')->group(function () {
        Route::get('opportunities', [AssignmentController::class, 'programs'])->middleware('permission:programs,view')->name('opportunities.index');
        Route::post('opportunities/{program}', [AssignmentController::class, 'apply'])->middleware('permission:registrations,create')->name('opportunities.apply');
        Route::post('attendance/{placement}/punch', [AttendanceController::class, 'punch'])->name('attendance.punch');
        Route::match(['get', 'post'], 'attendance/{placement}/scan', [AttendanceController::class, 'scan'])->middleware('signed')->name('attendance.scan');
        Route::post('submissions', [PortalReportController::class, 'submit'])->middleware('permission:reports,create')->name('submissions.store');
    });
    Route::middleware('active.role:supervisor,intern')->group(function () {
        Route::get('portal', [AssignmentController::class, 'index'])->name('portal.index');
        Route::get('submissions', [PortalReportController::class, 'index'])->middleware('permission:reports,view')->name('submissions.index');
        Route::post('submissions/{report}/review', [PortalReportController::class, 'review'])->middleware(['active.role:supervisor', 'permission:reports,edit'])->name('submissions.review');
        Route::get('inbox', [WorkController::class, 'inbox'])->name('inbox.index');
        Route::post('inbox/read', [WorkController::class, 'read'])->name('inbox.read');
    });
});

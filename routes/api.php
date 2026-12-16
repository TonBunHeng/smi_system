<?php

use App\Http\Controllers\Api\AccountApiController;
use App\Http\Controllers\Api\AttendanceApiController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CertificateApiController;
use App\Http\Controllers\Api\DocumentApiController;
use App\Http\Controllers\Api\EvaluationApiController;
use App\Http\Controllers\Api\InternApiController;
use App\Http\Controllers\Api\PlacementApiController;
use App\Http\Controllers\Api\ReportApiController;
use App\Http\Controllers\Api\ScheduleApiController;
use App\Http\Controllers\Api\SupervisorApiController;
use App\Http\Controllers\ChatController;
use Illuminate\Support\Facades\Route;

/*
| Mobile API for students and supervisors (docs/API.md). Administrators use the web system.
| Every route below checks the role, the module permission and, inside the controller, that the
| record belongs to a placement the user may see, exactly as the web pages do.
*/

Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::post('register', [AuthController::class, 'register'])->middleware('throttle:10,1');

// Students and supervisors
Route::middleware(['auth:sanctum', 'active.role:intern,supervisor'])->group(function () {
    Route::post('logout', [AuthController::class, 'logout']);
    Route::get('me', [AuthController::class, 'me']);
    Route::post('password', [AuthController::class, 'password'])->middleware('throttle:6,1');
    Route::get('profile', [AccountApiController::class, 'profile']);
    // POST as well as PUT, because a profile photo is sent as multipart form data.
    Route::match(['put', 'post'], 'profile', [AccountApiController::class, 'update'])->middleware('throttle:20,1');

    Route::get('notifications', [AccountApiController::class, 'notifications']);
    Route::post('notifications/read', [AccountApiController::class, 'readNotifications']);
    Route::post('notifications/{notification}/read', [AccountApiController::class, 'readNotification']);
    Route::get('announcements', [AccountApiController::class, 'announcements']);

    Route::get('contacts', [ChatController::class, 'index'])->middleware('permission:communication,view');
    Route::get('messages/{contact}', [ChatController::class, 'feed'])->middleware('permission:communication,view');
    Route::post('messages', [ChatController::class, 'send'])->middleware(['throttle:60,1', 'permission:communication,create']);

    Route::get('placements', [PlacementApiController::class, 'index'])->middleware('permission:registrations,view');
    Route::get('placements/{placement}', [PlacementApiController::class, 'show'])->middleware('permission:registrations,view');

    Route::get('reports', [ReportApiController::class, 'index'])->middleware('permission:reports,view');
    Route::get('reports/{report}', [ReportApiController::class, 'show'])->middleware('permission:reports,view');
    Route::post('reports/{report}/comment', [ReportApiController::class, 'comment'])->middleware(['throttle:30,1', 'permission:reports,view']);

    Route::get('attendance', [AttendanceApiController::class, 'index'])->middleware('permission:attendance,view');
    Route::get('schedule', [ScheduleApiController::class, 'index'])->middleware('permission:schedule,view');

    Route::get('documents', [DocumentApiController::class, 'index'])->middleware('permission:documents,view');
    Route::post('documents', [DocumentApiController::class, 'store'])->middleware(['throttle:10,1', 'permission:documents,create']);
    Route::get('documents/{document}/download', [DocumentApiController::class, 'download'])->middleware('permission:documents,view');
    Route::delete('documents/{document}', [DocumentApiController::class, 'destroy'])->middleware('permission:documents,delete');

    Route::get('evaluations', [EvaluationApiController::class, 'index'])->middleware('permission:evaluations,view');
    Route::get('certificates', [CertificateApiController::class, 'index'])->middleware('permission:certificates,view');
    Route::get('certificates/{certificate}', [CertificateApiController::class, 'show'])->middleware('permission:certificates,view');
});

// Students only
Route::middleware(['auth:sanctum', 'active.role:intern'])->group(function () {
    Route::get('dashboard', [InternApiController::class, 'dashboard']);
    Route::get('programs', [InternApiController::class, 'programs'])->middleware('permission:programs,view');
    Route::get('programs/{program}', [InternApiController::class, 'program'])->middleware('permission:programs,view');
    Route::post('programs/{program}/apply', [InternApiController::class, 'apply'])->middleware('permission:registrations,create');
    Route::get('applications', [InternApiController::class, 'applications'])->middleware('permission:registrations,view');
    Route::post('applications/{application}/cancel', [InternApiController::class, 'cancelApplication'])->middleware('permission:registrations,view');
    Route::post('profile/cv', [InternApiController::class, 'uploadCv'])->middleware('throttle:10,1');
    Route::delete('profile/cv', [InternApiController::class, 'deleteCv']);
    Route::post('reports', [InternApiController::class, 'storeReport'])->middleware('permission:reports,create');
    Route::put('reports/{report}', [InternApiController::class, 'updateReport'])->middleware('permission:reports,edit');
    Route::post('reports/{report}/resubmit', [ReportApiController::class, 'resubmit'])->middleware('permission:reports,edit');
    Route::get('evaluation', [InternApiController::class, 'evaluation']);
    Route::post('attendance/scan', [AttendanceApiController::class, 'scan'])->middleware(['throttle:20,1', 'permission:attendance,create']);
    Route::post('attendance/{placement}/punch', [AttendanceApiController::class, 'punch'])->middleware('permission:attendance,create');
});

// Supervisors only
Route::middleware(['auth:sanctum', 'active.role:supervisor'])->group(function () {
    Route::get('supervisor/dashboard', [SupervisorApiController::class, 'dashboard']);
    Route::get('supervisor/progress', [SupervisorApiController::class, 'progress'])->middleware('permission:registrations,view');
    Route::post('reports/{report}/review', [ReportApiController::class, 'review'])->middleware('permission:reports,edit');
    Route::get('attendance/{placement}/code', [AttendanceApiController::class, 'code'])->middleware('permission:attendance,create');
    Route::put('attendance/{attendance}', [AttendanceApiController::class, 'correct'])->middleware('permission:attendance,edit');
    Route::post('schedule', [ScheduleApiController::class, 'store'])->middleware('permission:schedule,create');
    Route::delete('schedule/{meeting}', [ScheduleApiController::class, 'destroy'])->middleware('permission:schedule,delete');
    Route::post('documents/{document}/review', [DocumentApiController::class, 'review'])->middleware('permission:documents,edit');
    Route::get('evaluation-criteria', [EvaluationApiController::class, 'criteria'])->middleware('permission:evaluations,view');
    Route::post('evaluations', [EvaluationApiController::class, 'store'])->middleware('permission:evaluations,create');
});

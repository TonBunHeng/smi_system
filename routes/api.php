<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\InternApiController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\ChatController;
use Illuminate\Support\Facades\Route;

Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::post('register', [AuthController::class, 'register'])->middleware('throttle:10,1');

Route::middleware(['auth:sanctum', 'active.role:intern'])->group(function () {
    Route::post('logout', [AuthController::class, 'logout']);
    Route::get('dashboard', [InternApiController::class, 'dashboard']);
    Route::get('programs', [InternApiController::class, 'programs'])->middleware('permission:programs,view');
    Route::post('programs/{program}/apply', [InternApiController::class, 'apply'])->middleware('permission:registrations,create');
    Route::get('applications', [InternApiController::class, 'applications'])->middleware('permission:registrations,view');
    Route::get('profile', [InternApiController::class, 'profileShow']);
    Route::post('profile/cv', [InternApiController::class, 'uploadCv']);
    Route::delete('profile/cv', [InternApiController::class, 'deleteCv']);
    Route::get('reports', [InternApiController::class, 'reports'])->middleware('permission:reports,view');
    Route::post('reports', [InternApiController::class, 'storeReport'])->middleware('permission:reports,create');
    Route::put('reports/{report}', [InternApiController::class, 'updateReport'])->middleware('permission:reports,edit');
    Route::get('evaluation', [InternApiController::class, 'evaluation']);
    Route::get('contacts', [ChatController::class, 'index'])->middleware('permission:communication,view');
    Route::get('messages/{contact}', [ChatController::class, 'feed'])->middleware('permission:communication,view');
    Route::post('messages', [ChatController::class, 'send'])->middleware(['throttle:60,1', 'permission:communication,create']);
    Route::get('attendance', [AttendanceController::class, 'index'])->middleware('permission:attendance,view');
    Route::post('attendance/{placement}/punch', [AttendanceController::class, 'punch'])->middleware('permission:attendance,create');
    Route::get('notifications', [InternApiController::class, 'notifications']);
    Route::post('notifications/read', [InternApiController::class, 'readNotifications']);
});

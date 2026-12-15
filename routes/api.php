<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\{AuthController,InternApiController};

Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::post('register', [AuthController::class, 'register'])->middleware('throttle:10,1');

Route::middleware(['auth:sanctum', function ($request, $next) {
    abort_unless($request->user()?->role === 'intern', 403);
    return $next($request);
}])->group(function () {
    Route::post('logout', [AuthController::class, 'logout']);
    Route::get('dashboard', [InternApiController::class, 'dashboard']);
    Route::get('programs', [InternApiController::class, 'programs']);
    Route::post('programs/{program}/apply', [InternApiController::class, 'apply']);
    Route::get('applications', [InternApiController::class, 'applications']);
    Route::get('profile', [InternApiController::class, 'profileShow']);
    Route::post('profile/cv', [InternApiController::class, 'uploadCv']);
    Route::delete('profile/cv', [InternApiController::class, 'deleteCv']);
    Route::get('reports', [InternApiController::class, 'reports']);
    Route::post('reports', [InternApiController::class, 'storeReport']);
    Route::put('reports/{report}', [InternApiController::class, 'updateReport']);
    Route::get('evaluation', [InternApiController::class, 'evaluation']);
    Route::post('messages', [InternApiController::class, 'sendMessage']);
    Route::get('notifications', [InternApiController::class, 'notifications']);
});

<?php

use Illuminate\Support\Facades\Route;
use App\Support\ApiResponse;

Route::prefix('auth')->group(function () {
    Route::post('/register', [\App\Http\Controllers\AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::post('/login', [\App\Http\Controllers\AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::middleware('jwt')->get('/me', [\App\Http\Controllers\AuthController::class, 'me']);
    Route::middleware('jwt')->post('/logout', [\App\Http\Controllers\AuthController::class, 'logout']);
});

Route::get('/health', function () {
    return ApiResponse::success([
        'status' => 'ok',
    ]);
});

Route::middleware('jwt')->group(function () {
    Route::get('/home/summary', [\App\Http\Controllers\HomeController::class, 'summary']);
    Route::get('/user/asset', [\App\Http\Controllers\UserController::class, 'asset']);
    Route::get('/user/invite', [\App\Http\Controllers\InviteController::class, 'mine']);
    Route::post('/deposits', [\App\Http\Controllers\DepositController::class, 'store'])->middleware('throttle:20,1');
    Route::post('/projects', [\App\Http\Controllers\ProjectController::class, 'store'])->middleware('throttle:20,1');
    Route::get('/projects/mine', [\App\Http\Controllers\ProjectController::class, 'mine']);
    Route::get('/projects/{id}', [\App\Http\Controllers\ProjectController::class, 'show'])->whereNumber('id');
    Route::post('/projects/{id}/invest', [\App\Http\Controllers\ProjectInvestmentController::class, 'invest'])
        ->whereNumber('id')
        ->middleware('throttle:60,1');
});

Route::get('/projects/public', [\App\Http\Controllers\ProjectController::class, 'publicList']);
Route::get('/projects/{id}', [\App\Http\Controllers\ProjectController::class, 'show'])->whereNumber('id');
Route::get('/invest-page', [\App\Http\Controllers\InvestPageController::class, 'apiShow']);

Route::prefix('admin')->middleware(['jwt', 'role:admin'])->group(function () {
    Route::post('/deposits/{id}/confirm', [\App\Http\Controllers\Admin\AdminDepositController::class, 'confirm'])
        ->middleware('throttle:60,1');

    Route::get('/projects', [\App\Http\Controllers\Admin\AdminProjectController::class, 'index']);
    Route::post('/projects/{id}/approve', [\App\Http\Controllers\Admin\AdminProjectController::class, 'approve'])
        ->middleware('throttle:60,1');
    Route::post('/projects/{id}/reject', [\App\Http\Controllers\Admin\AdminProjectController::class, 'reject'])
        ->middleware('throttle:60,1');
    Route::patch('/projects/{id}', [\App\Http\Controllers\Admin\AdminProjectController::class, 'update'])
        ->middleware('throttle:60,1');

    Route::post('/projects/{id}/pre-invest', [\App\Http\Controllers\Admin\AdminProjectInvestmentController::class, 'preInvest'])
        ->middleware('throttle:60,1');

    Route::post('/projects/{id}/profits/settle', [\App\Http\Controllers\Admin\AdminProjectProfitController::class, 'settle'])
        ->middleware('throttle:60,1');

    Route::get('/invest-page', [\App\Http\Controllers\Admin\AdminInvestPageController::class, 'show'])
        ->middleware('throttle:60,1');
    Route::put('/invest-page', [\App\Http\Controllers\Admin\AdminInvestPageController::class, 'update'])
        ->middleware('throttle:60,1');
    Route::post('/invest-page/publish', [\App\Http\Controllers\Admin\AdminInvestPageController::class, 'publish'])
        ->middleware('throttle:60,1');
    Route::post('/invest-page/upload-image', [\App\Http\Controllers\Admin\AdminInvestPageController::class, 'uploadImage'])
        ->middleware('throttle:60,1');
});

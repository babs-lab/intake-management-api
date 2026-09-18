<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\RegisterController;
use App\Http\Controllers\Api\IntakeRequestController;
use App\Http\Controllers\Api\PmoController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\VerificationController;
use App\Http\Controllers\Api\AnalyticsController;
use App\Http\Controllers\Api\SlaController;
use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\DepartmentController;

Route::post('/register', [RegisterController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::get('/email/verify/{id}/{hash}', [VerificationController::class, 'verify'])
    ->name('verification.verify');

Route::get('/test-login', function() {
    return response()->json(['message' => 'Test endpoint works']);
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', [AuthController::class, 'user']);
    Route::put('/user', [AuthController::class, 'updateProfile']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/email/resend', [VerificationController::class, 'resend'])
        ->name('verification.resend');

    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markAsRead']);
    Route::patch('/notifications/read-all', [NotificationController::class, 'markAllAsRead']);

    Route::get('/intake-requests', [IntakeRequestController::class, 'index']);
    Route::post('/intake-requests', [IntakeRequestController::class, 'store']);
    Route::get('/intake-requests/stats', [IntakeRequestController::class, 'stats']);
    Route::get('/intake-requests/{intakeRequest}', [IntakeRequestController::class, 'show']);
    Route::put('/intake-requests/{intakeRequest}', [IntakeRequestController::class, 'update']);
    Route::delete('/intake-requests/{intakeRequest}', [IntakeRequestController::class, 'destroy']);

    // PMO routes
    Route::middleware('role:pmo')->group(function () {
        Route::post('/intake-requests/{intakeRequest}/enrich', [PmoController::class, 'enrich']);
        Route::post('/intake-requests/{intakeRequest}/score', [PmoController::class, 'score']);
    });

    // Approver routes
    Route::middleware('role:approver')->group(function () {
        Route::post('/intake-requests/{intakeRequest}/status', [PmoController::class, 'updateStatus']);
    });

    // PMO & Approver analytics routes
    Route::middleware('role:pmo|approver')->group(function () {
        // Analytics
        Route::get('/analytics/overview', [AnalyticsController::class, 'overview']);
        Route::get('/analytics/priorities', [AnalyticsController::class, 'priorities']);
        Route::get('/analytics/relations', [AnalyticsController::class, 'relations']);
        Route::get('/analytics/relations/{intakeRequest}', [AnalyticsController::class, 'requestRelations']);
        Route::get('/analytics/trends', [AnalyticsController::class, 'trends']);
        Route::get('/analytics/heatmap', [AnalyticsController::class, 'heatmap']);
        
        // SLA Admin routes
        Route::get('/sla/config', [SlaController::class, 'index']);
        Route::post('/sla/config', [SlaController::class, 'store']);
        Route::get('/sla/breaches', [SlaController::class, 'breaches']);
        Route::get('/sla/overview', [SlaController::class, 'overview']);
        Route::get('/holidays', [SlaController::class, 'holidays']);
        Route::post('/holidays', [SlaController::class, 'storeHoliday']);
        Route::put('/holidays/{holiday}', [SlaController::class, 'updateHoliday']);
        Route::delete('/holidays/{holiday}', [SlaController::class, 'destroyHoliday']);
    });

    // SLA status (accessible by all authenticated users for their requests)
    Route::get('/sla/status/{intakeRequest}', [SlaController::class, 'status']);

    // Super-admin routes
    Route::middleware('role:super-admin')->prefix('admin')->group(function () {
        Route::get('/users', [AdminController::class, 'users']);
        Route::post('/users', [AdminController::class, 'store']);
        Route::get('/users/{id}', [AdminController::class, 'show']);
        Route::put('/users/{id}', [AdminController::class, 'update']);
        Route::delete('/users/{id}', [AdminController::class, 'destroy']);
        Route::put('/users/{id}/role', [AdminController::class, 'updateRole']);
        Route::put('/users/{id}/verify', [AdminController::class, 'verifyEmail']);
        Route::get('/logs', [AdminController::class, 'logs']);
        Route::get('/stats', [AdminController::class, 'stats']);
        Route::get('/departments', [DepartmentController::class, 'index']);
        Route::post('/departments', [DepartmentController::class, 'store']);
        Route::put('/departments/{department}', [DepartmentController::class, 'update']);
        Route::delete('/departments/{department}', [DepartmentController::class, 'destroy']);
    });
});

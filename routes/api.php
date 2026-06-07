<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\MinisterNoteController;
use App\Http\Controllers\ProjectPhaseController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\NotificationController;

// Public routes
Route::post('/login', [AuthController::class, 'login']);

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    
    // Projects
    Route::apiResource('projects', ProjectController::class);
    Route::post('/projects/{id}/submit-for-review', [ProjectController::class, 'submitForReview']);

    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);
    Route::patch('/notifications/read-all', [NotificationController::class, 'markAllAsRead']);
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::patch('/notifications/{id}/read', [NotificationController::class, 'markAsRead']);
    
    // Minister Notes
    Route::post('/projects/{projectId}/notes', [MinisterNoteController::class, 'store']);
    Route::get('/projects/{projectId}/notes', [MinisterNoteController::class, 'show']);

    // Minister note unique
    Route::get('/projects/{projectId}/minister-note', [MinisterNoteController::class, 'getUniqueNote']);
    Route::post('/projects/{projectId}/minister-note', [MinisterNoteController::class, 'storeOrUpdate']);
    Route::delete('/projects/{projectId}/minister-note', [MinisterNoteController::class, 'deleteNote']);
    
    // Project Phases
    Route::get('/projects/{projectId}/phases', [ProjectPhaseController::class, 'index']);
    Route::post('/projects/{projectId}/phases', [ProjectPhaseController::class, 'store']);
    Route::get('/projects/{projectId}/phases/{phaseId}', [ProjectPhaseController::class, 'show']);
    Route::put('/projects/{projectId}/phases/{phaseId}', [ProjectPhaseController::class, 'update']);
    Route::delete('/projects/{projectId}/phases/{phaseId}', [ProjectPhaseController::class, 'destroy']);
    Route::patch('/projects/{projectId}/phases/{phaseId}/status', [ProjectPhaseController::class, 'updateStatus']);
    Route::put('/projects/{projectId}/phases/reorder', [ProjectPhaseController::class, 'reorder']);

    // Users management (only admin via middleware inside controller)
    Route::apiResource('users', UserController::class);
});





Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

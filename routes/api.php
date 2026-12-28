<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BoardController;
use App\Http\Controllers\Api\BoardFormController;
use App\Http\Controllers\Api\CardController;
use App\Http\Controllers\Api\ColumnController;
use App\Http\Controllers\Api\IntegrationController;
use App\Http\Controllers\Api\SavedFilterController;
use App\Http\Controllers\Api\WorkspaceController;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', fn (Request $request) => new UserResource($request->user()));

    Route::get('/boards', [BoardController::class, 'index']);
    Route::post('/boards', [BoardController::class, 'store']);
    Route::get('/boards/{board}', [BoardController::class, 'show'])
        ->whereNumber('board')
        ->middleware('can:view,board');
    Route::patch('/boards/{board}', [BoardController::class, 'update'])
        ->whereNumber('board')
        ->middleware('can:update,board');
    Route::delete('/boards/{board}', [BoardController::class, 'destroy'])
        ->whereNumber('board')
        ->middleware('can:delete,board');

    Route::post('/boards/{board}/columns', [ColumnController::class, 'store'])
        ->whereNumber('board')
        ->middleware('can:update,board');
    Route::patch('/columns/{column}', [ColumnController::class, 'update'])
        ->whereNumber('column')
        ->middleware('can:update,column');
    Route::delete('/columns/{column}', [ColumnController::class, 'destroy'])
        ->whereNumber('column')
        ->middleware('can:delete,column');

    Route::post('/columns/{column}/cards', [CardController::class, 'store'])
        ->whereNumber('column')
        ->middleware('can:createCard,column');
    Route::patch('/cards/{card}', [CardController::class, 'update'])
        ->whereNumber('card')
        ->middleware('can:update,card');
    Route::delete('/cards/{card}', [CardController::class, 'destroy'])
        ->whereNumber('card')
        ->middleware('can:delete,card');
    Route::post('/cards/{card}/move', [CardController::class, 'move'])
        ->whereNumber('card')
        ->middleware('can:move,card');
    Route::post('/cards/{card}/status', [CardController::class, 'setStatus'])
        ->whereNumber('card')
        ->middleware('can:move,card');

    // Workspace navigation, search, notifications, and space views
    Route::get('/overview', [WorkspaceController::class, 'overview']);
    Route::get('/search', [WorkspaceController::class, 'search']);
    Route::get('/notifications', [WorkspaceController::class, 'notifications']);
    Route::post('/notifications/read', [WorkspaceController::class, 'markNotificationsRead']);

    Route::post('/boards/{board}/star', [WorkspaceController::class, 'toggleStar'])
        ->whereNumber('board')
        ->middleware('can:update,board');
    Route::get('/boards/{board}/activity', [WorkspaceController::class, 'activity'])
        ->whereNumber('board')
        ->middleware('can:view,board');
    Route::get('/boards/{board}/summary', [WorkspaceController::class, 'summary'])
        ->whereNumber('board')
        ->middleware('can:view,board');
    Route::get('/boards/{board}/reports', [WorkspaceController::class, 'reports'])
        ->whereNumber('board')
        ->middleware('can:view,board');
    Route::get('/boards/{board}/dashboard-layout', [WorkspaceController::class, 'getDashboardLayout'])
        ->whereNumber('board')
        ->middleware('can:view,board');
    Route::put('/boards/{board}/dashboard-layout', [WorkspaceController::class, 'saveDashboardLayout'])
        ->whereNumber('board')
        ->middleware('can:update,board');

    Route::get('/boards/{board}/forms', [BoardFormController::class, 'index'])
        ->whereNumber('board')
        ->middleware('can:view,board');
    Route::post('/boards/{board}/forms', [BoardFormController::class, 'store'])
        ->whereNumber('board')
        ->middleware('can:update,board');
    Route::post('/boards/{board}/forms/submit', [BoardFormController::class, 'submit'])
        ->whereNumber('board')
        ->middleware('can:update,board');

    Route::get('/boards/{board}/development', [IntegrationController::class, 'development'])
        ->whereNumber('board')
        ->middleware('can:view,board');

    Route::get('/saved-filters', [SavedFilterController::class, 'index']);
    Route::post('/saved-filters', [SavedFilterController::class, 'store']);
    Route::delete('/saved-filters/{savedFilter}', [SavedFilterController::class, 'destroy'])
        ->whereNumber('savedFilter');

    Route::get('/integrations', [IntegrationController::class, 'index']);
    Route::put('/integrations/{provider}', [IntegrationController::class, 'update']);
    Route::delete('/integrations/{provider}', [IntegrationController::class, 'destroy']);

    Route::post('/ai/ask', [IntegrationController::class, 'askAi']);
    Route::post('/ai/duplicates', [IntegrationController::class, 'duplicates']);
    Route::post('/ai/triage', [IntegrationController::class, 'triage']);
    Route::put('/user/notification-preferences', [WorkspaceController::class, 'updateNotificationPreferences']);
});

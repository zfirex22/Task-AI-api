<?php

use App\Http\Controllers\Api\AgentController;
use App\Http\Controllers\Api\AiController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\RagController;
use App\Http\Controllers\Api\TagController;
use App\Http\Controllers\Api\TaskController;
use Illuminate\Support\Facades\Route;

// Rotte pubbliche: registrazione e login (restituiscono un token).
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Rotte protette: serve un token valido nell'header
//   Authorization: Bearer <token>
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);

    // CRUD completo dei task: index, store, show, update, destroy.
    Route::apiResource('tasks', TaskController::class);

    // Liste di appoggio per le tendine dell'app.
    Route::get('/projects', [ProjectController::class, 'index']);
    Route::get('/tags', [TagController::class, 'index']);

    // Funzioni AI. throttle:10,1 = al massimo 10 richieste al minuto per utente:
    // ogni chiamata consuma il limite del piano gratuito del fornitore.
    Route::middleware('throttle:10,1')->group(function () {
        Route::post('/ai/parse-tasks', [AiController::class, 'parseTasks']);
        Route::post('/ai/chat', [AiController::class, 'chat']);
        Route::post('/ai/agent', [AgentController::class, 'chat']);
        Route::post('/ai/dispense', [RagController::class, 'ask']);
    });
});

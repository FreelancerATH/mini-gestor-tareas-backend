<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TareaController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::get('/tareas', [TareaController::class, 'index']); 
Route::post('/tareas', [TareaController::class, 'store']);
Route::get('/tareas/{tarea_id}', [TareaController::class, 'show']);
Route::put('/tareas/{tarea_id}', [TareaController::class, 'update']);
Route::delete('/tareas/{id}', [TareaController::class, 'destroy']);

//Route::get('/tareas/status/{status}', [TareaController::class, 'getByStatus']);
Route::patch('/tareas/{tarea}/progress', [TareaController::class, 'markAsInProgress']);
Route::post('/tareas/{tarea}/complete', [TareaController::class, 'markAsCompleted']);
Route::post('/tareas/{tarea}/cancel', [TareaController::class, 'markAsCancelled']);

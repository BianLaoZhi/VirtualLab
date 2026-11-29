<?php

use App\Http\Controllers\{AuthController, AgendaController, SolverController};
use Illuminate\Support\Facades\Route;

// Endpoint Publik: Login, Registrasi, Plot PNG, & Unduh CSV
Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);
Route::get('/plots/{file}', [SolverController::class, 'plot']);
Route::get('/export-csv', [SolverController::class, 'exportCsv']);

// Endpoint Terproteksi: Wajib Header 'Authorization: Bearer <token>'
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/agendas', [AgendaController::class, 'index']);
    Route::post('/agendas', [AgendaController::class, 'store']);
    Route::put('/agendas/{id}', [AgendaController::class, 'update']);
    Route::delete('/agendas/{id}', [AgendaController::class, 'destroy']);
    Route::post('/solve', [SolverController::class, 'solve']);
});

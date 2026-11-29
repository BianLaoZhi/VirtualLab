<?php

use App\Http\Controllers\{AgendaController, SolverController};
use Illuminate\Support\Facades\Route;

Route::get('/', [AgendaController::class, 'index'])->name('lab.index');
Route::post('/agenda', [AgendaController::class, 'store'])->name('agenda.store');
Route::put('/agenda/{id}', [AgendaController::class, 'update'])->name('agenda.update');
Route::delete('/agenda/{id}', [AgendaController::class, 'destroy'])->name('agenda.destroy');
Route::post('/solve', [SolverController::class, 'solve'])->name('solver.solve');
Route::put('/riwayat/{id}/verify', [SolverController::class, 'toggleVerify'])->name('riwayat.verify');
Route::delete('/riwayat/{id}', [SolverController::class, 'destroy'])->name('riwayat.destroy');
Route::get('/export-csv', [SolverController::class, 'exportCsv'])->name('lab.export');

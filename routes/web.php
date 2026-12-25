<?php

use App\Http\Controllers\AiParserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MasterDataController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

// Halaman Login (hanya untuk tamu yang belum login)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

// Semua halaman sistem RWWD terkunci (wajib login)
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/ai-parser', [AiParserController::class, 'index'])->name('ai.index');
    Route::post('/ai-parser/parse', [AiParserController::class, 'parse'])->name('ai.parse');
    Route::post('/ai-parser/store-batch', [AiParserController::class, 'storeBatch'])->name('ai.store-batch');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/queue', [ReportController::class, 'queue'])->name('reports.queue');
    Route::post('/reports/queue/approve-all', [ReportController::class, 'approveAllDrafts'])->name('reports.approve-all');
    Route::post('/reports/{report}/approve', [ReportController::class, 'approveDraft'])->name('reports.approve');
    Route::get('/reports/export', [ReportController::class, 'exportExcel'])->name('reports.export');
    Route::get('/reports/create', [ReportController::class, 'create'])->name('reports.create');
    Route::post('/reports', [ReportController::class, 'store'])->name('reports.store');
    Route::get('/reports/{report}/edit', [ReportController::class, 'edit'])->name('reports.edit');
    Route::put('/reports/{report}', [ReportController::class, 'update'])->name('reports.update');
    Route::delete('/reports/{report}', [ReportController::class, 'destroy'])->name('reports.destroy');

    Route::get('/master/equipments', [MasterDataController::class, 'equipments'])->name('master.equipments');
    Route::post('/master/equipments', [MasterDataController::class, 'storeEquipment'])->name('master.equipments.store');
    Route::delete('/master/equipments/{equipment}', [MasterDataController::class, 'destroyEquipment'])->name('master.equipments.destroy');

    Route::get('/master/personnels', [MasterDataController::class, 'personnels'])->name('master.personnels');
    Route::post('/master/personnels', [MasterDataController::class, 'storePersonnel'])->name('master.personnels.store');
    Route::delete('/master/personnels/{personnel}', [MasterDataController::class, 'destroyPersonnel'])->name('master.personnels.destroy');
});
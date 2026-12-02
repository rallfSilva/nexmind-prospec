<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AgencyController;
use App\Http\Controllers\AgendaController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CrmController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DiagnosisController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\PipelineController;
use App\Http\Controllers\PortfolioController;
use App\Http\Controllers\ScoreController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/entrar', [LoginController::class, 'create'])->name('login');
    Route::post('/entrar', [LoginController::class, 'store'])->name('login.store');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::post('/sair', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/orgaos', [AgencyController::class, 'index'])->name('agencies.index');
    Route::get('/orgaos/exportar', [AgencyController::class, 'export'])->name('agencies.export');
    Route::get('/orgaos/{agency}', [AgencyController::class, 'show'])->name('agencies.show');

    Route::get('/orgaos/{agency}/diagnostico', DiagnosisController::class)->name('agencies.diagnosis');
    Route::post('/orgaos/{agency}/oportunidade', [CrmController::class, 'start'])->name('crm.start');
    Route::put('/orgaos/{agency}/oportunidade', [CrmController::class, 'update'])->name('crm.update');
    Route::post('/orgaos/{agency}/contatos', [CrmController::class, 'storeContact'])->name('crm.contacts.store');
    Route::delete('/contatos/{contact}', [CrmController::class, 'destroyContact'])->name('crm.contacts.destroy');
    Route::post('/orgaos/{agency}/atividades', [CrmController::class, 'storeActivity'])->name('crm.activities.store');
    Route::post('/orgaos/{agency}/lembretes', [CrmController::class, 'storeReminder'])->name('crm.reminders.store');
    Route::patch('/lembretes/{reminder}', [CrmController::class, 'toggleReminder'])->name('crm.reminders.toggle');

    Route::get('/funil', [PipelineController::class, 'index'])->name('pipeline.index');
    Route::patch('/funil/{opportunity}', [PipelineController::class, 'move'])->name('pipeline.move');
    Route::get('/agenda', AgendaController::class)->name('agenda');

    Route::get('/minha-conta', [AccountController::class, 'edit'])->name('account');
    Route::put('/minha-conta/senha', [AccountController::class, 'updatePassword'])->name('account.password');

    Route::middleware('can:manage-data')->group(function () {
        Route::get('/importacoes', [ImportController::class, 'index'])->name('imports.index');
        Route::post('/importacoes', [ImportController::class, 'store'])->name('imports.store');
        Route::get('/carteira', PortfolioController::class)->name('portfolio');
        Route::get('/pontuacao', [ScoreController::class, 'edit'])->name('score.edit');
        Route::put('/pontuacao', [ScoreController::class, 'update'])->name('score.update');
        Route::post('/pontuacao/padrao', [ScoreController::class, 'reset'])->name('score.reset');
    });

    Route::middleware('can:admin')->group(function () {
        Route::get('/usuarios', [UserController::class, 'index'])->name('users.index');
        Route::post('/usuarios', [UserController::class, 'store'])->name('users.store');
        Route::put('/usuarios/{user}', [UserController::class, 'update'])->name('users.update');
    });
});

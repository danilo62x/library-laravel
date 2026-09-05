<?php

use App\Http\Controllers\AppController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\SiteController;
use Illuminate\Support\Facades\Route;

// ─── Site público ────────────────────────────────────────────
Route::get('/', [SiteController::class, 'home'])->name('home');
Route::get('/acervo', [SiteController::class, 'catalog'])->name('catalog');
Route::get('/obra/{slug}', [SiteController::class, 'work'])->name('work');
Route::get('/minha-estante', [SiteController::class, 'myShelf'])->name('my-shelf');
Route::get('/como-funciona', [SiteController::class, 'howItWorks'])->name('how-it-works');

// ─── Autenticação (só visitante, layout em branco) ───────────
Route::middleware('guest.mock')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    Route::get('/registro', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/registro', [AuthController::class, 'register'])->name('register.submit');
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// ─── Área do bibliotecário (sidebar + topbar, auth-gated mock) ───
Route::middleware('auth.mock')->group(function () {
    Route::get('/app', [AppController::class, 'dashboard'])->name('dashboard');
    Route::get('/app/circulacao', [AppController::class, 'circulation'])->name('app.circulation');
    Route::get('/app/acervo', [AppController::class, 'collection'])->name('app.collection');
    Route::get('/app/obra/{id}', [AppController::class, 'work'])->name('app.work');
    Route::get('/app/leitores', [AppController::class, 'readers'])->name('app.readers');
    Route::get('/app/reservas', [AppController::class, 'holds'])->name('app.holds');
    Route::get('/app/multas', [AppController::class, 'fines'])->name('app.fines');
    Route::get('/app/relatorios', [AppController::class, 'reports'])->name('app.reports');
    Route::get('/app/configuracoes', [AppController::class, 'settings'])->name('app.settings');
});

// ─── Fallback 404 ────────────────────────────────────────────
Route::fallback(fn () => response()->view('pages.not-found', ['pageTitle' => '404'], 404));

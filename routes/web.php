<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\RsaController;
use App\Http\Controllers\AuthController;

// --- ROUTE AUTHENTICATION MANUAL ---
Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);

Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register']);

Route::post('/logout', [AuthController::class, 'logout'])->name('logout');


// --- ROUTE APLIKASI RSA (Perlu Login) ---
Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [RsaController::class, 'index'])->name('dashboard');
    Route::post('/generate-keys', [RsaController::class, 'generateKeys'])->name('rsa.generate');
    Route::post('/send-message', [RsaController::class, 'sendMessage'])->name('rsa.send');
    Route::post('/decrypt-message/{id}', [RsaController::class, 'decryptMessage'])->name('rsa.decrypt');
});
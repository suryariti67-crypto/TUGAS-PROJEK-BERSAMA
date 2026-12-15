<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\TransaksiController;
use Illuminate\Support\Facades\Route;

// INPUT: Akses URL /login & /register, serta pengiriman data form login/register/logout
// OUTPUT: Menampilkan halaman auth, memproses autentikasi/registrasi, atau mengarahkan setelah logout
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');

Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->name('register.store');

Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Semua rute di bawah ini dilindungi middleware 'auth' (wajib login dulu)
Route::middleware('auth')->group(function () {
    // INPUT: Request GET ke halaman utama '/' (memakai session user yang login)
    // OUTPUT: Merender dashboard keuangan milik user aktif
    Route::get('/', [TransaksiController::class, 'index'])->name('keuangan.index');

    // INPUT: Data form transaksi baru / ID & data edit / ID transaksi yang dihapus
    // OUTPUT: Redirect kembali ke '/' dengan pesan status CRUD
    Route::post('/transaksi', [TransaksiController::class, 'store'])->name('transaksi.store');
    Route::put('/transaksi/{id}', [TransaksiController::class, 'update'])->name('transaksi.update');
    Route::delete('/transaksi/{id}', [TransaksiController::class, 'destroy'])->name('transaksi.destroy');

    // INPUT: Request analisis atau pesan chat + history dari user yang login
    // OUTPUT: Kembali ke halaman dengan hasil analisis atau balasan JSON dari Gemini
    Route::post('/transaksi/analisis-gemini', [TransaksiController::class, 'analisisGemini'])
        ->name('transaksi.analisis-gemini');
    Route::post('/transaksi/chat-gemini', [TransaksiController::class, 'chatGemini'])
        ->name('transaksi.chat-gemini');
});
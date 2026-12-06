<?php

use App\Http\Controllers\Api\AnalyticsController;
use App\Http\Controllers\Api\ChatController;
use App\Http\Controllers\Api\ConversationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Layanan Customer Service AI — Kebun Sayur
|--------------------------------------------------------------------------
| Dipakai oleh dua klien:
|   1. Widget chatbot pelanggan (publik, identitas = session_token)
|   2. Dashboard Admin CS & Analitik
*/

Route::get('/health', fn () => response()->json([
    'ok' => true,
    'waktu' => now()->toIso8601String(),
]));

/* ---------------- Sisi pelanggan (widget) ---------------- */
Route::post('/chat', [ChatController::class, 'send'])->name('api.chat.send');
Route::post('/chat/order', [ChatController::class, 'order'])->name('api.chat.order');
Route::post('/chat/upload', [ChatController::class, 'upload'])->name('api.chat.upload');
Route::get('/chat/{sessionToken}', [ChatController::class, 'history'])->name('api.chat.history');

/* ---------------- Sisi admin CS & analitik (WAJIB LOGIN) ----------------
   Rute ini memakai middleware `web` (sesi + CSRF) agar autentikasi berbasis
   sesi dari halaman Blade langsung berlaku, tanpa perlu token Sanctum.
   Karena itu setiap permintaan POST dari dashboard mengirim header X-CSRF-TOKEN. */
Route::middleware(['web', 'auth', 'role:admin_cs,pemilik,kasir'])->group(function () {
    Route::get('/conversations', [ConversationController::class, 'index'])->name('api.conversations.index');
    Route::get('/notifications', [ConversationController::class, 'notifications'])->name('api.notifications');
    Route::get('/conversations/{conversation}', [ConversationController::class, 'show'])->name('api.conversations.show');
    Route::post('/conversations/{conversation}/takeover', [ConversationController::class, 'takeover'])->name('api.conversations.takeover');
    Route::post('/conversations/{conversation}/messages', [ConversationController::class, 'store'])->name('api.conversations.store');
    Route::post('/conversations/{conversation}/close', [ConversationController::class, 'close'])->name('api.conversations.close');
    Route::delete('/conversations', [ConversationController::class, 'destroyBulk'])->name('api.conversations.destroy-bulk');
    Route::delete('/conversations/{conversation}', [ConversationController::class, 'destroy'])->name('api.conversations.destroy');
});

Route::middleware(['web', 'auth', 'role:admin_cs,pemilik'])->group(function () {
    Route::get('/analytics/summary', [AnalyticsController::class, 'summary'])->name('api.analytics.summary');
    Route::get('/analytics/export', [AnalyticsController::class, 'export'])->name('api.analytics.export');
});

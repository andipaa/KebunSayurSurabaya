<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\FileDownloadController;
use App\Http\Controllers\IntentController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderManageController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Support\Facades\Route;

/* ---------------- Publik ---------------- */
Route::get('/', function () {
    $articles = \App\Models\Article::published()->latest('published_at')->limit(8)->get();
    $featuredGalleries = \App\Models\Gallery::active()->featured()->orderBy('order_column')->latest('id')->limit(8)->get();
    if ($featuredGalleries->isEmpty()) {
        $featuredGalleries = \App\Models\Gallery::active()->orderBy('order_column')->latest('id')->limit(8)->get();
    }
    $setting = \App\Models\PaymentSetting::current();
    return view('landing', compact('articles', 'featuredGalleries', 'setting'));
})->name('landing');
Route::get('/katalog', [\App\Http\Controllers\CatalogPublicController::class, 'index'])->name('catalog.index');
Route::get('/galeri', [\App\Http\Controllers\GalleryPublicController::class, 'index'])->name('galleries.index');
Route::get('/artikel', [\App\Http\Controllers\ArticlePublicController::class, 'index'])->name('articles.index');
Route::get('/artikel/{slug}', [\App\Http\Controllers\ArticlePublicController::class, 'show'])->name('articles.show');
Route::get('/unduh-berkas', [FileDownloadController::class, 'download'])->name('file.download');

/* Fallback server file storage aman untuk shared hosting / InfinityFree */
Route::get('/berkas/{path}', [FileDownloadController::class, 'view'])
    ->where('path', '[a-zA-Z0-9/_.\-]+')
    ->name('file.view');

/* ---------------- Autentikasi ---------------- */
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::post('/keluar', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

/* ---------------- Panel Internal ---------------- */
Route::middleware(['auth', 'prevent-back'])->group(function () {
    /* Kotak Masuk: seluruh staf internal (termasuk Kasir). */
    Route::middleware('role:admin_cs,pemilik,kasir')->group(function () {
        Route::view('/dashboard', 'dashboard')->name('dashboard');
    });

    /* ---------------- Admin CS & Pemilik ---------------- */
    Route::middleware('role:admin_cs,pemilik')->group(function () {
        Route::get('/faq-intent', [IntentController::class, 'index'])->name('intents.index');
        Route::post('/faq-intent', [IntentController::class, 'store'])->name('intents.store');
        Route::put('/faq-intent/{intent}', [IntentController::class, 'update'])->name('intents.update');
        Route::delete('/faq-intent/{intent}', [IntentController::class, 'destroy'])->name('intents.destroy');

        Route::get('/kelola-artikel', [\App\Http\Controllers\ArticleAdminController::class, 'index'])->name('admin.articles.index');
        Route::get('/kelola-artikel/buat', [\App\Http\Controllers\ArticleAdminController::class, 'create'])->name('admin.articles.create');
        Route::post('/kelola-artikel', [\App\Http\Controllers\ArticleAdminController::class, 'store'])->name('admin.articles.store');
        Route::get('/kelola-artikel/{article}/edit', [\App\Http\Controllers\ArticleAdminController::class, 'edit'])->name('admin.articles.edit');
        Route::put('/kelola-artikel/{article}', [\App\Http\Controllers\ArticleAdminController::class, 'update'])->name('admin.articles.update');
        Route::delete('/kelola-artikel/{article}', [\App\Http\Controllers\ArticleAdminController::class, 'destroy'])->name('admin.articles.destroy');

        Route::get('/kelola-galeri', [\App\Http\Controllers\GalleryAdminController::class, 'index'])->name('admin.galleries.index');
        Route::get('/kelola-galeri/buat', [\App\Http\Controllers\GalleryAdminController::class, 'create'])->name('admin.galleries.create');
        Route::post('/kelola-galeri', [\App\Http\Controllers\GalleryAdminController::class, 'store'])->name('admin.galleries.store');
        Route::get('/kelola-galeri/{gallery}/edit', [\App\Http\Controllers\GalleryAdminController::class, 'edit'])->name('admin.galleries.edit');
        Route::put('/kelola-galeri/{gallery}', [\App\Http\Controllers\GalleryAdminController::class, 'update'])->name('admin.galleries.update');
        Route::delete('/kelola-galeri/{gallery}', [\App\Http\Controllers\GalleryAdminController::class, 'destroy'])->name('admin.galleries.destroy');
    });

    /* ---------------- Stok: dibaca semua staf, diubah Kasir & Pemilik ---------------- */
    Route::middleware('role:admin_cs,kasir,pemilik')->group(function () {
        Route::get('/kelola-stok', [StockController::class, 'index'])->name('stocks.index');
        Route::get('/kelola-stok/riwayat', [StockController::class, 'history'])->name('stocks.history');
    });

    /* ---------------- Kasir & Pemilik: Stok, POS, Laporan ---------------- */
    Route::middleware('role:kasir,pemilik')->group(function () {
        Route::get('/kelola-stok/{product}/riwayat', [StockController::class, 'productHistory'])->name('stocks.product');
        Route::post('/kelola-stok', [StockController::class, 'store'])->name('stocks.store');
        Route::put('/kelola-stok/{product}', [StockController::class, 'update'])->name('stocks.update');
        Route::post('/kelola-stok/{product}/gerak', [StockController::class, 'adjust'])->name('stocks.adjust');

        Route::get('/kasir', [PosController::class, 'index'])->name('pos.index');
        Route::post('/kasir', [PosController::class, 'store'])->name('pos.store');

        Route::get('/kasir/pesanan', [OrderController::class, 'index'])->name('orders.index');
        Route::get('/kasir/kelola-pesanan', [OrderManageController::class, 'index'])->name('orders.manage');
        Route::delete('/kasir/kelola-pesanan', [OrderManageController::class, 'destroyBulk'])->name('orders.manage.destroy-bulk');
        Route::patch('/kasir/kelola-pesanan/{order}', [OrderManageController::class, 'update'])->name('orders.manage.update');
        Route::get('/kasir/pesanan/{order}', [OrderController::class, 'show'])->name('orders.show');
        Route::patch('/kasir/pesanan/{order}/sesuaikan-timbangan', [OrderController::class, 'adjustWeights'])->name('orders.adjustWeights');
        Route::post('/kasir/pesanan/{order}/konfirmasi', [OrderController::class, 'confirm'])->name('orders.confirm');
        Route::post('/kasir/pesanan/{order}/kirim', [OrderController::class, 'ship'])->name('orders.ship');
        Route::post('/kasir/pesanan/{order}/selesai', [OrderController::class, 'complete'])->name('orders.complete');
        Route::post('/kasir/pesanan/{order}/batal', [OrderController::class, 'cancel'])->name('orders.cancel');

        Route::get('/kasir/pengeluaran', [\App\Http\Controllers\ExpenseController::class, 'index'])->name('expenses.index');
        Route::post('/kasir/pengeluaran', [\App\Http\Controllers\ExpenseController::class, 'store'])->name('expenses.store');
        Route::delete('/kasir/pengeluaran/{expense}', [\App\Http\Controllers\ExpenseController::class, 'destroy'])->name('expenses.destroy');

        Route::get('/kasir/laporan', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/kasir/laporan/cetak-pdf', [ReportController::class, 'print'])->name('reports.print');
        Route::get('/kasir/laporan/export-csv', [ReportController::class, 'exportCsv'])->name('reports.exportCsv');

        Route::get('/kasir/metode-bayar', [\App\Http\Controllers\PaymentSettingController::class, 'index'])->name('payment-settings.index');
        Route::put('/kasir/metode-bayar', [\App\Http\Controllers\PaymentSettingController::class, 'update'])->name('payment-settings.update');
    });

    /* ---------------- Profil Sendiri (semua role) ---------------- */
    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');

    /* ---------------- Pemilik Khusus ---------------- */
    Route::middleware('role:pemilik')->group(function () {
        Route::view('/analitik', 'analytics')->name('analytics');
        Route::get('/analitik/cetak-pdf', function (\Illuminate\Http\Request $request) {
            $analyticsCtrl = app(\App\Http\Controllers\Api\AnalyticsController::class);
            [$dari, $sampai] = $analyticsCtrl->resolveDateRange($request);
            $data = $analyticsCtrl->buildSummary($dari, $sampai);

            return view('analytics-print', compact('data'));
        })->name('analytics.print');

        // Kelola akun user
        Route::get('/kelola-akun', [UserManagementController::class, 'index'])->name('users.index');
        Route::get('/kelola-akun/{user}/edit', [UserManagementController::class, 'edit'])->name('users.edit');
        Route::put('/kelola-akun/{user}', [UserManagementController::class, 'update'])->name('users.update');

        // Hapus log (soft delete) — khusus pemilik
        Route::delete('/kasir/pesanan/hapus-log',    [\App\Http\Controllers\LogCleanupController::class, 'destroyOrders'])->name('log.orders.destroy');
        Route::delete('/kelola-stok/hapus-log',      [\App\Http\Controllers\LogCleanupController::class, 'destroyStockMovements'])->name('log.stocks.destroy');
        Route::delete('/kasir/pengeluaran/hapus-log',[\App\Http\Controllers\LogCleanupController::class, 'destroyExpenses'])->name('log.expenses.destroy');
    });
});

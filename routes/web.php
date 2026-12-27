<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\HistoricalImportController;
use App\Http\Controllers\MosqueSettingsController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TransactionAttachmentController;
use App\Http\Middleware\EnsureActiveAdministrator;
use App\Http\Middleware\PreventPrivateCaching;
use App\Livewire\AuditHistory;
use App\Livewire\DifferenceHistory;
use App\Livewire\ExpenseManager;
use App\Livewire\FridayDraft;
use App\Livewire\IncomeManager;
use App\Livewire\MasterData;
use App\Livewire\ReportOverview;
use App\Livewire\TransactionHistory;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::view('/login', 'auth.login')->name('login');
    Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:30,1')->name('login.store');
});

Route::middleware(['auth', EnsureActiveAdministrator::class, 'auth.session', PreventPrivateCaching::class])->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::view('/profil', 'profile')->name('profile.edit');
    Route::patch('/profil', [ProfileController::class, 'update'])->middleware('throttle:10,1')->name('profile.update');
    Route::put('/profil/password', [ProfileController::class, 'password'])->middleware('throttle:10,1')->name('profile.password');
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
    Route::get('/master/{kind}', MasterData::class)->whereIn('kind', ['kategori', 'akun', 'metode', 'pecahan'])->name('master.index');
    Route::get('/pemasukan', IncomeManager::class)->name('income.index');
    Route::get('/pengeluaran', ExpenseManager::class)->name('expense.index');
    Route::get('/perhitungan-jumat', FridayDraft::class)->name('friday.drafts');
    Route::get('/riwayat-selisih', DifferenceHistory::class)->name('difference.history');
    Route::get('/laporan/{mode}', ReportOverview::class)->whereIn('mode', ['mingguan', 'bulanan', 'tahunan'])->name('reports.index');
    Route::get('/laporan/{mode}/keluaran/{format}', [ExportController::class, 'report'])
        ->whereIn('mode', ['mingguan', 'bulanan', 'tahunan'])->whereIn('format', ['preview', 'xlsx', 'pdf', 'print'])->name('reports.export');
    Route::get('/riwayat-transaksi', TransactionHistory::class)->name('transactions.history');
    Route::get('/transaksi/{transaction}/bukti', [TransactionAttachmentController::class, 'index'])->name('attachments.index');
    Route::post('/transaksi/{transaction}/bukti', [TransactionAttachmentController::class, 'store'])->middleware('throttle:10,1')->name('attachments.store');
    Route::get('/transaksi/{transaction}/bukti/{attachment}', [TransactionAttachmentController::class, 'download'])->name('attachments.download');
    Route::get('/riwayat-transaksi/keluaran/{format}', [ExportController::class, 'history'])
        ->whereIn('format', ['preview', 'xlsx', 'pdf', 'print'])->name('transactions.export');
    Route::get('/riwayat-aktivitas', AuditHistory::class)->name('audit.history');
    Route::get('/impor-data', [HistoricalImportController::class, 'index'])->name('imports.index');
    Route::get('/impor-data/template/{mode}', [HistoricalImportController::class, 'template'])->name('imports.template');
    Route::post('/impor-data/pratinjau', [HistoricalImportController::class, 'preview'])->middleware('throttle:10,1')->name('imports.preview');
    Route::post('/impor-data/konfirmasi', [HistoricalImportController::class, 'commit'])->middleware('throttle:3,1')->name('imports.commit');
    Route::get('/backup', [BackupController::class, 'index'])->name('backup.index');
    Route::post('/backup', [BackupController::class, 'create'])->middleware('throttle:3,1')->name('backup.create');
    Route::post('/backup/preflight', [BackupController::class, 'preflight'])->middleware('throttle:5,1')->name('backup.preflight');
    Route::post('/backup/{id}/verify', [BackupController::class, 'verify'])->middleware('throttle:10,1')->name('backup.verify');
    Route::post('/backup/{id}/download', [BackupController::class, 'download'])->middleware('throttle:10,1')->name('backup.download');
    Route::get('/pengaturan', [MosqueSettingsController::class, 'index'])->name('settings.index');
    Route::post('/pengaturan/identitas', [MosqueSettingsController::class, 'identity'])->name('settings.identity');
    Route::post('/pengaturan/saldo-awal', [MosqueSettingsController::class, 'baseline'])->name('settings.baseline');
    Route::post('/pengaturan/periode', [MosqueSettingsController::class, 'cutoff'])->name('settings.cutoff');
});

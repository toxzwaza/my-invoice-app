<?php

use App\Http\Controllers\CompanyController;
use App\Http\Controllers\EstimateController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
|--------------------------------------------------------------------------
| Web Routes (個人用 見積・請求 管理)
|--------------------------------------------------------------------------
| ログイン不要で利用
*/

Route::get('/', fn () => redirect()->route('estimates.index'));

Route::get('/manual', fn () => Inertia::render('Manual/Index'))->name('manual');

// 取引先マスタ
Route::resource('companies', CompanyController::class)->except(['show']);

// 見積
Route::resource('estimates', EstimateController::class);
Route::post('estimates/{estimate}/duplicate', [EstimateController::class, 'duplicate'])->name('estimates.duplicate');
Route::post('estimates/{estimate}/create-invoice', [EstimateController::class, 'createInvoice'])->name('estimates.create-invoice');
Route::post('estimates/{estimate}/memos', [EstimateController::class, 'storeMemo'])->name('estimates.memos.store');
Route::put('estimates/{estimate}/memos/{memo}', [EstimateController::class, 'updateMemo'])->name('estimates.memos.update');
Route::delete('estimates/{estimate}/memos/{memo}', [EstimateController::class, 'destroyMemo'])->name('estimates.memos.destroy');
Route::post('estimates/{estimate}/pdf', [EstimateController::class, 'uploadPdf'])->name('estimates.upload-pdf');
Route::get('estimates/{estimate}/print', [EstimateController::class, 'print'])->name('estimates.print');
Route::put('estimates/{estimate}/column-settings', [EstimateController::class, 'updateColumnSettings'])->name('estimates.column-settings.update');

// 請求
Route::resource('invoices', InvoiceController::class);
Route::post('invoices/{invoice}/duplicate', [InvoiceController::class, 'duplicate'])->name('invoices.duplicate');
Route::post('invoices/{invoice}/memos', [InvoiceController::class, 'storeMemo'])->name('invoices.memos.store');
Route::put('invoices/{invoice}/memos/{memo}', [InvoiceController::class, 'updateMemo'])->name('invoices.memos.update');
Route::delete('invoices/{invoice}/memos/{memo}', [InvoiceController::class, 'destroyMemo'])->name('invoices.memos.destroy');
Route::post('invoices/{invoice}/pdf', [InvoiceController::class, 'uploadPdf'])->name('invoices.upload-pdf');
Route::get('invoices/{invoice}/print', [InvoiceController::class, 'print'])->name('invoices.print');
Route::put('invoices/{invoice}/column-settings', [InvoiceController::class, 'updateColumnSettings'])->name('invoices.column-settings.update');

// 認証が必要なルート（Breeze 既存）
Route::get('/dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__ . '/auth.php';

<?php

use App\Http\Controllers\UserController;

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;

use App\Http\Controllers\ProductController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\CurrencyController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReceivingNotesController;
use App\Services\ZohoService;
use App\Models\Transaction;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('login', [AuthController::class, 'login'])->name('login.post');
Route::post('logout', [AuthController::class, 'logout'])->name('logout');

// Reports
Route::get('/product-report', [ReportController::class, 'productReport'])->name('product_report');
Route::get('/sales-report', [ReportController::class, 'salesReport'])->name('sales_report');
Route::get('/invoice', [ReportController::class, 'invoice'])->name('invoice.download');
Route::get('/receiving-notes/{id}', [ReportController::class, 'receivingNotes'])->name('receiving-notes');

Route::post('/midtrans/callback', [App\Http\Controllers\TransactionController::class, 'callback']);

// Authenticated routes
Route::middleware('auth')->group(function () {
    // Admin routes
    Route::prefix('admin')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'indexAdmin'])->name('admin.dashboard');
        Route::view('/report', 'admin.report.index')->name('admin.report');

        // Profile
        Route::get('/profile/{id}', [ProfileController::class, 'showProfile'])->name('profile.show');
        Route::put('/profile/{id}', [ProfileController::class, 'updateProfile'])->name('profile.update');





        // Products
        Route::get('/product', [ProductController::class, 'index'])->name('admin.products.index');
        Route::get('/product/add', [ProductController::class, 'create'])->name('product.create');
        Route::get('/product/{product_id}', [ProductController::class, 'show'])->name('admin.products.show');
        Route::post('/product/store', [ProductController::class, 'store'])->name('admin.products.store');
        Route::get('/product/edit/{product_id}', [ProductController::class, 'edit'])->name('admin.products.edit');
        Route::put('/product/update/{product_id}', [ProductController::class, 'update'])->name('admin.products.update');
        Route::delete('/product/delete/{product_id}', [ProductController::class, 'destroy'])->name('admin.products.delete');



        // Receiving Notes
        Route::get('/receivingNotes', [ReceivingNotesController::class, 'index'])->name('admin.receivingNotes.index');
        Route::get('/receivingNotes/add', [ReceivingNotesController::class, 'add'])->name('receivingNotes.create');
        Route::post('/receivingNotes/store', [ReceivingNotesController::class, 'store'])->name('receivingNotes.store');
        Route::delete('/receivingNotes/delete/{id}', [ReceivingNotesController::class, 'destroy'])->name('receivingNotes.destroy');

        // Transactions
        Route::get('/transaction', [TransactionController::class, 'indexAdmin'])->name('admin.transaction.index');

        // Users
        Route::get('/user', [UserController::class, 'index'])->name('admin.user.index');
        Route::get('/user/add', [UserController::class, 'add'])->name('user.create');
        Route::get('/user/{id}', [UserController::class, 'show'])->name('admin.user.show');
        Route::post('/user/store', [UserController::class, 'store'])->name('admin.user.store');
        Route::get('/user/edit/{id}', [UserController::class, 'edit'])->name('admin.user.edit');
        Route::put('/user/update/{id}', [UserController::class, 'update'])->name('admin.user.update');
        Route::delete('/user/delete/{id}', [UserController::class, 'destroy'])->name('admin.user.delete');

        // Currency
        Route::get('/currency', [CurrencyController::class, 'index'])->name('admin.currency.index');
        Route::post('/currency/update', [CurrencyController::class, 'update'])->name('currency.update');
    });

    // Kasir
    Route::get('/kasir/dashboard', [DashboardController::class, 'indexKasir'])->name('kasir.dashboard');
    Route::get('/transaction', [TransactionController::class, 'index'])->name('kasir.transaction.index');
    Route::get('/transaction/add', [TransactionController::class, 'add'])->name('transaction.create');
    Route::post('/transaction/store', [TransactionController::class, 'store'])->name('kasir.transaction.store');
    Route::get('/transaction/pay/{id}', [App\Http\Controllers\TransactionController::class, 'show'])->name('kasir.transaction.show');

    
    });
use Illuminate\Support\Facades\Log;    
use Illuminate\Support\Facades\Http;


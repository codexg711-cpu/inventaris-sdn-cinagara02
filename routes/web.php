<?php

use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReturnController;
use App\Http\Middleware\PreventBrowserBackCache;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route(Auth::guard('web')->check() ? 'dashboard' : 'login'))
    ->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])
        ->middleware('throttle:login')
        ->name('login.store');
});

Route::middleware(['auth', PreventBrowserBackCache::class])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'redirectByRole'])->name('dashboard');
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::get('/locations', [LocationController::class, 'index'])->name('locations.index');
    Route::get('/items', [ItemController::class, 'index'])->name('items.index');
    Route::get('/items/{item}', [ItemController::class, 'show'])->name('items.show');
    Route::get('/loans', [LoanController::class, 'index'])->name('loans.index');
    Route::get('/loans/create', [LoanController::class, 'create'])->middleware('role:guru')->name('loans.create');
    Route::post('/loans', [LoanController::class, 'store'])->middleware('role:guru')->name('loans.store');
    Route::get('/loans/{loan}', [LoanController::class, 'show'])->name('loans.show');
    Route::get('/returns', [ReturnController::class, 'index'])->name('returns.index');
    Route::get('/returns/{itemReturn}', [ReturnController::class, 'show'])->name('returns.show');
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/inventory', [ReportController::class, 'inventory'])->name('reports.inventory');
    Route::get('/reports/loans', [ReportController::class, 'loans'])->name('reports.loans');
    Route::get('/reports/returns', [ReportController::class, 'returns'])->name('reports.returns');
    Route::get('/reports/summary', [ReportController::class, 'summary'])->name('reports.summary');
    Route::get('/reports/{report}/print', [ReportController::class, 'print'])->whereIn('report', ['inventory', 'loans', 'returns', 'summary'])->name('reports.print');
    Route::get('/reports/{report}/export.csv', [ReportController::class, 'export'])->whereIn('report', ['inventory', 'loans', 'returns', 'summary'])->name('reports.export');

    Route::get('/admin/dashboard', [DashboardController::class, 'admin'])
        ->middleware('role:admin')
        ->name('admin.dashboard');

    Route::get('/guru/dashboard', [DashboardController::class, 'guru'])
        ->middleware('role:guru')
        ->name('guru.dashboard');

    Route::get('/kepsek/dashboard', [DashboardController::class, 'kepsek'])
        ->middleware('role:kepsek')
        ->name('kepsek.dashboard');

    Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function () {
        Route::get('diagnostics/php-extensions', fn () => response()->json([
            'php_version' => PHP_VERSION,
            'extensions' => [
                'zip' => extension_loaded('zip'),
                'gd' => extension_loaded('gd'),
            ],
        ]))->name('diagnostics.php-extensions');
        Route::resource('users', UserController::class)->except('show');
        Route::get('categories/create', [CategoryController::class, 'create'])->name('categories.create');
        Route::post('categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::get('categories/import/template', [CategoryController::class, 'downloadTemplate'])->name('categories.import.template');
        Route::post('categories/import/preview', [CategoryController::class, 'previewImport'])->name('categories.import.preview');
        Route::post('categories/import', [CategoryController::class, 'import'])->name('categories.import');
        Route::get('categories/{category}/edit', [CategoryController::class, 'edit'])->name('categories.edit');
        Route::put('categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::delete('categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');
        Route::get('locations/create', [LocationController::class, 'create'])->name('locations.create');
        Route::post('locations', [LocationController::class, 'store'])->name('locations.store');
        Route::get('locations/{location}/edit', [LocationController::class, 'edit'])->name('locations.edit');
        Route::put('locations/{location}', [LocationController::class, 'update'])->name('locations.update');
        Route::delete('locations/{location}', [LocationController::class, 'destroy'])->name('locations.destroy');
        Route::get('items/create', [ItemController::class, 'create'])->name('items.create');
        Route::post('items', [ItemController::class, 'store'])->name('items.store');
        Route::get('items/{item}/edit', [ItemController::class, 'edit'])->name('items.edit');
        Route::put('items/{item}', [ItemController::class, 'update'])->name('items.update');
        Route::delete('items/{item}', [ItemController::class, 'destroy'])->name('items.destroy');
        Route::post('loans/{loan}/approve', [LoanController::class, 'approve'])->name('loans.approve');
        Route::post('loans/{loan}/reject', [LoanController::class, 'reject'])->name('loans.reject');
        Route::post('loans/{loan}/issue', [LoanController::class, 'issue'])->name('loans.issue');
        Route::get('loans/{loan}/returns/create', [ReturnController::class, 'create'])->name('returns.create');
        Route::post('loans/{loan}/returns', [ReturnController::class, 'store'])->name('returns.store');
    });
});

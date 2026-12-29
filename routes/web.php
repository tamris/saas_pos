<?php

use App\Http\Controllers\AuthController;
use App\Livewire\Catalog\CatalogManager;
use App\Livewire\Customers\CustomerManager;
use App\Livewire\Dashboard\TenantDashboard;
use App\Livewire\Inventory\InventoryManager;
use App\Livewire\Pos\PosTerminal;
use App\Livewire\Pos\ShiftManager;
use App\Livewire\SelfOrder\MenuPage;
use App\Livewire\Settings\ShopSettings;
use App\Livewire\SuperAdmin\TenantManager;
use App\Livewire\Transactions\TransactionIndex;
use App\Livewire\Users\StaffManager;
use App\Models\Plan;
use Illuminate\Support\Facades\Route;

// 1. Landing Page SaaS
Route::get('/', function () {
    $plans = Plan::query()->where('is_active', true)->orderBy('price_monthly')->get();

    return view('marketing.landing', compact('plans'));
})->name('landing');

// 2. Auth & Onboarding Tenant
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// 3. Super Admin Panel
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'super.admin'])
    ->group(function () {
        Route::get('/', TenantManager::class)->name('dashboard');
    });

// 4. Tenant App Back Office (SaaS Multi-Tenant Logic + noli_coffee UI/UX)
Route::prefix('app')
    ->name('app.')
    ->middleware(['auth', 'tenant.auth', 'tenant.active'])
    ->group(function () {
        Route::get('/', TenantDashboard::class)->name('dashboard');
        Route::get('/pos', PosTerminal::class)->name('pos');
        Route::get('/transactions', TransactionIndex::class)->name('transactions');
        Route::get('/shifts', ShiftManager::class)->name('shifts');
        Route::get('/catalog', CatalogManager::class)->name('catalog');
        Route::get('/inventory', InventoryManager::class)->name('inventory');
        Route::get('/customers', CustomerManager::class)->name('customers');
        Route::get('/users', StaffManager::class)->name('users');
        Route::get('/settings', ShopSettings::class)->name('settings');
    });

// 5. Public Self-Order Menu per Tenant
Route::prefix('order/{tenant:slug}')
    ->name('self-order.')
    ->middleware(['tenant.slug', 'tenant.active'])
    ->group(function () {
        Route::get('/', MenuPage::class)->name('menu');
    });

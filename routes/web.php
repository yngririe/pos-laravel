<?php

use App\Http\Controllers\Admin\CashierController;
use App\Http\Controllers\Admin\DailyFinanceController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\StatisticsController;
use App\Http\Controllers\Admin\StatisticsReportController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Cashier\HomeController;
use App\Http\Controllers\Cashier\OrderController;
use App\Http\Controllers\Cashier\ServedController;
use App\Http\Controllers\Owner\AccountController as OwnerAccountController;
use App\Http\Controllers\Owner\BranchController as OwnerBranchController;
use App\Http\Controllers\Owner\DashboardController as OwnerDashboardController;
use App\Http\Controllers\Owner\MenuController as OwnerMenuController;
use App\Http\Controllers\Owner\MyAccountController as OwnerMyAccountController;
use App\Http\Controllers\Owner\ReportController as OwnerReportController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Super\AccountController as SuperAccountController;
use App\Http\Controllers\Super\BranchController as SuperBranchController;
use App\Http\Controllers\Super\BusinessController as SuperBusinessController;
use App\Http\Controllers\Super\DashboardController as SuperDashboardController;
use App\Http\Controllers\Super\MyAccountController as SuperMyAccountController;
use App\Http\Middleware\EnsureActiveAccount;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureBranchStaff;
use App\Http\Middleware\EnsureOwner;
use App\Http\Middleware\EnsureSuperadmin;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => Auth::check() ? redirect()->route('home') : redirect()->route('login'));

// ── Guests only ────────────────────────────────────────────────────────────
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.attempt');

    Route::get('/forgot-password', [PasswordResetController::class, 'showForgot'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password', [PasswordResetController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:10,1')->name('password.update');
});

// ── Logged in ──────────────────────────────────────────────────────────────
Route::middleware(['auth', EnsureActiveAccount::class])->group(function () {
    Route::get('/logout', [AuthController::class, 'logout'])->name('logout');

    // ── Superadmin only: businesses, branches and accounts ─────────────────────────────
    Route::middleware(EnsureSuperadmin::class)->prefix('super')->name('super.')->group(function () {
        Route::get('/', [SuperDashboardController::class, 'index'])->name('dashboard');

        Route::get('/businesses', [SuperBusinessController::class, 'index'])->name('businesses.index');
        Route::get('/businesses/create', [SuperBusinessController::class, 'create'])->name('businesses.create');
        Route::post('/businesses', [SuperBusinessController::class, 'store'])->middleware('throttle:20,1')->name('businesses.store');
        Route::get('/businesses/{business}/edit', [SuperBusinessController::class, 'edit'])->name('businesses.edit');
        Route::put('/businesses/{business}', [SuperBusinessController::class, 'update'])->name('businesses.update');
        Route::post('/businesses/{business}/toggle', [SuperBusinessController::class, 'toggle'])->name('businesses.toggle');

        Route::get('/branches', [SuperBranchController::class, 'index'])->name('branches.index');
        Route::get('/branches/create', [SuperBranchController::class, 'create'])->name('branches.create');
        Route::post('/branches', [SuperBranchController::class, 'store'])->name('branches.store');
        Route::get('/branches/{branch}/edit', [SuperBranchController::class, 'edit'])->name('branches.edit');
        Route::put('/branches/{branch}', [SuperBranchController::class, 'update'])->name('branches.update');
        Route::post('/branches/{branch}/toggle', [SuperBranchController::class, 'toggle'])->name('branches.toggle');

        Route::get('/accounts', [SuperAccountController::class, 'index'])->name('accounts.index');
        Route::get('/accounts/create', [SuperAccountController::class, 'create'])->name('accounts.create');
        Route::post('/accounts', [SuperAccountController::class, 'store'])->middleware('throttle:20,1')->name('accounts.store');
        Route::get('/accounts/{user}/edit', [SuperAccountController::class, 'edit'])->name('accounts.edit');
        Route::put('/accounts/{user}', [SuperAccountController::class, 'update'])->name('accounts.update');
        Route::post('/accounts/{user}/toggle', [SuperAccountController::class, 'toggle'])->name('accounts.toggle');
        Route::post('/accounts/{user}/password', [SuperAccountController::class, 'resetPassword'])->middleware('throttle:20,1')->name('accounts.password');

        Route::get('/account', [SuperMyAccountController::class, 'show'])->name('account');
        Route::post('/account', [SuperMyAccountController::class, 'update'])->name('account.update');
        Route::post('/account/password', [SuperMyAccountController::class, 'password'])->middleware('throttle:10,1')->name('account.password');
    });

    // ── Owner only: one business's branches, staff and master menu ───────────
    Route::middleware(EnsureOwner::class)->prefix('owner')->name('owner.')->group(function () {
        Route::get('/', [OwnerDashboardController::class, 'index'])->name('dashboard');

        Route::get('/report', [OwnerReportController::class, 'report'])->middleware('throttle:20,1')->name('report');

        Route::get('/branches', [OwnerBranchController::class, 'index'])->name('branches.index');
        Route::get('/branches/create', [OwnerBranchController::class, 'create'])->name('branches.create');
        Route::post('/branches', [OwnerBranchController::class, 'store'])->middleware('throttle:20,1')->name('branches.store');
        Route::get('/branches/{branch}/edit', [OwnerBranchController::class, 'edit'])->name('branches.edit');
        Route::put('/branches/{branch}', [OwnerBranchController::class, 'update'])->name('branches.update');
        Route::post('/branches/{branch}/toggle', [OwnerBranchController::class, 'toggle'])->name('branches.toggle');

        Route::get('/accounts', [OwnerAccountController::class, 'index'])->name('accounts.index');
        Route::get('/accounts/create', [OwnerAccountController::class, 'create'])->name('accounts.create');
        Route::post('/accounts', [OwnerAccountController::class, 'store'])->middleware('throttle:20,1')->name('accounts.store');
        Route::get('/accounts/{user}/edit', [OwnerAccountController::class, 'edit'])->name('accounts.edit');
        Route::put('/accounts/{user}', [OwnerAccountController::class, 'update'])->name('accounts.update');
        Route::post('/accounts/{user}/toggle', [OwnerAccountController::class, 'toggle'])->name('accounts.toggle');
        Route::post('/accounts/{user}/password', [OwnerAccountController::class, 'resetPassword'])->middleware('throttle:20,1')->name('accounts.password');

        Route::get('/menu', [OwnerMenuController::class, 'index'])->name('menu.index');
        Route::get('/menu/create', [OwnerMenuController::class, 'create'])->name('menu.create');
        Route::post('/menu', [OwnerMenuController::class, 'store'])->name('menu.store');
        Route::get('/menu/{menuItem}/edit', [OwnerMenuController::class, 'edit'])->name('menu.edit');
        Route::put('/menu/{menuItem}', [OwnerMenuController::class, 'update'])->name('menu.update');
        Route::post('/menu/{menuItem}/toggle', [OwnerMenuController::class, 'toggle'])->name('menu.toggle');
        Route::delete('/menu/{menuItem}', [OwnerMenuController::class, 'destroy'])->name('menu.destroy');

        Route::get('/account', [OwnerMyAccountController::class, 'show'])->name('account');
        Route::post('/account', [OwnerMyAccountController::class, 'update'])->name('account.update');
        Route::post('/account/password', [OwnerMyAccountController::class, 'password'])->middleware('throttle:10,1')->name('account.password');
    });

    // ── Branch staff (admin + cashier): everything that works inside one branch ──
    Route::middleware(EnsureBranchStaff::class)->group(function () {
        Route::get('/home', function () {
            return view('shared.pos-shell');
        })->name('home');

        Route::get('/pos/home', [HomeController::class, 'index'])->name('pos.home');
        Route::get('/receipt-settings', [HomeController::class, 'receiptSettings'])->name('receipt.settings');

        Route::get('/orders', [OrderController::class, 'index'])->name('orders');
        Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
        Route::get('/orders/next-beeper', [OrderController::class, 'nextBeeper'])->name('orders.next-beeper');
        Route::get('/orders/{order}/receipt', [OrderController::class, 'receipt'])->whereNumber('order')->name('orders.receipt');
        Route::post('/orders/update', [OrderController::class, 'update'])->name('orders.update');
        Route::post('/orders/serve', [OrderController::class, 'serve'])->name('orders.serve');
        Route::post('/orders/void', [OrderController::class, 'void'])->name('orders.void');
        Route::get('/order-notifications', [OrderController::class, 'notifications'])->name('orders.notifications');

        Route::get('/served', [ServedController::class, 'index'])->name('served');

        Route::get('/profile', [ProfileController::class, 'show'])->name('profile');
        Route::post('/profile', [ProfileController::class, 'update'])->name('profile.update');

        // ── Admin only ─────────────────────────────────────────────────────
        Route::middleware(EnsureAdmin::class)->group(function () {
            Route::get('/settings', [SettingsController::class, 'index'])->name('settings');
            Route::post('/settings/store', [SettingsController::class, 'saveStore'])->name('settings.store.save');
            Route::post('/settings/receipt', [SettingsController::class, 'saveReceipt'])->name('settings.receipt.save');
            Route::post('/settings/hours', [SettingsController::class, 'saveHours'])->name('settings.hours.save');
            Route::delete('/settings/hours/scheduled', [SettingsController::class, 'cancelHoursChange'])->name('settings.hours.cancel');
            Route::post('/settings/printer', [SettingsController::class, 'savePrinter'])->name('settings.printer.save');
            Route::post('/settings/logo', [SettingsController::class, 'uploadLogo'])->name('settings.logo');
            Route::delete('/settings/logo', [SettingsController::class, 'resetLogo'])->name('settings.logo.reset');
            Route::put('/settings/menu/{menuItem}', [SettingsController::class, 'updateMenu'])->name('settings.menu.update');
            Route::patch('/settings/menu/{menuItem}/availability', [SettingsController::class, 'toggleMenu'])->name('settings.menu.toggle');

            Route::get('/statistics', [StatisticsController::class, 'index'])->name('statistics');
            Route::get('/statistics/report', [StatisticsReportController::class, 'report'])->name('statistics.report');
            Route::post('/statistics/daily-cash', [DailyFinanceController::class, 'saveDailyCash'])->name('statistics.daily-cash');
            Route::post('/statistics/expenses', [DailyFinanceController::class, 'addExpense'])->name('statistics.expenses.store');
            Route::put('/statistics/expenses/{expense}', [DailyFinanceController::class, 'updateExpense'])->name('statistics.expenses.update');

            Route::get('/cashiers/create', [CashierController::class, 'create'])->name('cashiers.create');
            Route::post('/cashiers', [CashierController::class, 'store'])->name('cashiers.store');
        });
    });
});

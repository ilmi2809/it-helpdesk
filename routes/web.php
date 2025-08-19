<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Agent\AgentDashboardController;
use App\Http\Controllers\Agent\AgentTicketController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\TicketController as AdminTicketController;
use App\Http\Controllers\TicketController as PublicTicketController;
use App\Http\Controllers\Technician\TechnicianDashboardController;
use App\Http\Controllers\Technician\TechnicianTicketController;
use App\Http\Middleware\CheckRole;

/*
|--------------------------------------------------------------------------
| 🔐 AUTH ROUTES
|--------------------------------------------------------------------------
*/
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

/*
|--------------------------------------------------------------------------
| 🏠 PUBLIC LANDING
|--------------------------------------------------------------------------
*/
Route::get('/', function () {
    return view('welcome');
});

/*
|--------------------------------------------------------------------------
| 🛠 ADMIN ROUTES
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', CheckRole::class . ':admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

    // 📊 Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // 👥 User Management (Technician handled here too)
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');

    // add numeric constraint to avoid accidental matches
    Route::get('/users/{user}/edit', [UserController::class, 'edit'])
        ->whereNumber('user')
        ->name('users.edit');
    Route::put('/users/{user}', [UserController::class, 'update'])
        ->whereNumber('user')
        ->name('users.update');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])
        ->whereNumber('user')
        ->name('users.destroy');

    // 🗂 Categories
    Route::resource('categories', CategoryController::class)->except(['show']);

    // 🎫 Tickets (index & show) + numeric guard
    Route::get('/tickets', [AdminTicketController::class, 'index'])->name('tickets.index');
    Route::get('/tickets/{ticket}', [AdminTicketController::class, 'show'])
        ->whereNumber('ticket')
        ->name('tickets.show');
});

/*
|--------------------------------------------------------------------------
| 👤 USER ROUTES
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', CheckRole::class . ':user'])
    ->prefix('user')
    ->name('user.')
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'user'])->name('dashboard');

        // ⚠️ URUTAN PENTING: index & create HARUS di atas show
        Route::get('/tickets', [PublicTicketController::class, 'index'])->name('tickets.index');
        Route::get('/tickets/create', [PublicTicketController::class, 'create'])->name('tickets.create');
        Route::post('/tickets', [PublicTicketController::class, 'store'])->name('tickets.store');

        // show dibatasi hanya angka supaya 'create' tidak tertangkap sebagai {ticket}
        Route::get('/tickets/{ticket}', [PublicTicketController::class, 'show'])
            ->whereNumber('ticket')
            ->name('tickets.show');

        // API categories tree (untuk dropdown kategori di form)
        Route::get('/api/categories/tree', [CategoryController::class, 'tree'])
            ->name('categories.tree');
    });

/*
|--------------------------------------------------------------------------
| 🧑‍💼 AGENT ROUTES
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', CheckRole::class . ':helpdesk_agent'])
    ->prefix('agent')
    ->name('agent.')
    ->group(function () {
        Route::get('/dashboard', [AgentDashboardController::class, 'index'])->name('dashboard');

        // letakkan rute 'manual' sebelum {ticket} untuk menghindari bentrok
        Route::get('/tickets', [AgentTicketController::class, 'index'])->name('tickets.index');
        Route::get('/tickets/manual', [AgentTicketController::class, 'manualList'])->name('tickets.manual');
        Route::get('/tickets/{ticket}/manual-assign', [AgentTicketController::class, 'manualAssign'])
            ->whereNumber('ticket')
            ->name('tickets.manual-assign');

        Route::get('/tickets/{ticket}', [AgentTicketController::class, 'show'])
            ->whereNumber('ticket')
            ->name('tickets.show');

        Route::post('/tickets/{ticket}/assign', [AgentTicketController::class, 'storeAssign'])
            ->whereNumber('ticket')
            ->name('tickets.assign');
    });

/*
|--------------------------------------------------------------------------
| 🛠 TECHNICIAN (IT_SUPPORT) ROUTES
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', CheckRole::class . ':it_support'])
    ->prefix('technician')
    ->name('technician.')
    ->group(function () {
        Route::get('/dashboard', [TechnicianDashboardController::class, 'index'])->name('dashboard');

        Route::get('/tickets', [TechnicianTicketController::class, 'index'])->name('tickets.index');
        Route::get('/tickets/{ticket}', [TechnicianTicketController::class, 'show'])
            ->whereNumber('ticket')
            ->name('tickets.show');

        Route::put('/tickets/{ticket}', [TechnicianTicketController::class, 'update'])
            ->whereNumber('ticket')
            ->name('tickets.update');

        Route::post('/tickets/{ticket}/reply', [TechnicianTicketController::class, 'reply'])
            ->whereNumber('ticket')
            ->name('tickets.reply');
    });

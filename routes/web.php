<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Agent\AgentDashboardController;
use App\Http\Controllers\Agent\AgentTicketController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CategorySlaController;
use App\Http\Controllers\Admin\PriorityController;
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

    // 🔧 SLA Priorities

    Route::get('/priorities', [PriorityController::class, 'index'])->name('priorities.index');
    // Route::put('/priorities', [PriorityController::class, 'updateAll'])->name('priorities.updateAll');
    Route::get('/priorities/{priority}/edit', [PriorityController::class, 'edit'])->name('priorities.edit');
    Route::put('/priorities/{priority}', [PriorityController::class, 'update'])->name('priorities.update');
    Route::post('priorities/update-all', [App\Http\Controllers\Admin\PriorityController::class, 'updateAll'])->name('priorities.updateAll');

    // 📊 Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // 👥 User Management
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');

    Route::get('/users/{user}/edit', [UserController::class, 'edit'])
        ->whereNumber('user')->name('users.edit');
    Route::put('/users/{user}', [UserController::class, 'update'])
        ->whereNumber('user')->name('users.update');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])
        ->whereNumber('user')->name('users.destroy');

    // 🗂 Categories
    Route::resource('categories', CategoryController::class)->except(['show']);

    // ➕ SLA management per kategori
    Route::get('/categories/{category}/sla', [\App\Http\Controllers\Admin\CategorySlaController::class, 'edit'])
        ->whereNumber('category')->name('categories.sla.edit');
    Route::put('/categories/{category}/sla', [\App\Http\Controllers\Admin\CategorySlaController::class, 'update'])
        ->whereNumber('category')->name('categories.sla.update');

    // 🎫 Tickets
    Route::get('/tickets', [AdminTicketController::class, 'index'])->name('tickets.index');
    Route::get('/tickets/{ticket}', [AdminTicketController::class, 'show'])
        ->whereNumber('ticket')->name('tickets.show');

    // Update status/priority/assignee
    Route::put('/tickets/{ticket}', [AdminTicketController::class, 'update'])
        ->whereNumber('ticket')->name('tickets.update');

    // Quick reply/comment (opsional)
    Route::post('/tickets/{ticket}/reply', [AdminTicketController::class, 'reply'])
        ->whereNumber('ticket')->name('tickets.reply');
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
        // Dashboard
        Route::get('/dashboard', [DashboardController::class, 'user'])->name('dashboard');

        // ⚠️ URUTAN PENTING: index & create HARUS di atas show (agar '/create' tidak ditangkap sebagai {ticket})
        Route::get('/tickets', [PublicTicketController::class, 'index'])->name('tickets.index');
        Route::get('/tickets/create', [PublicTicketController::class, 'create'])->name('tickets.create');
        Route::post('/tickets', [PublicTicketController::class, 'store'])->name('tickets.store');

        // Detail tiket user
        Route::get('/tickets/{ticket}', [PublicTicketController::class, 'show'])
            ->whereNumber('ticket')
            ->name('tickets.show');

        // User actions
        Route::post('/tickets/{ticket}/reply', [PublicTicketController::class, 'reply'])
            ->whereNumber('ticket')
            ->name('tickets.reply');

        Route::post('/tickets/{ticket}/cancel', [PublicTicketController::class, 'cancel'])
            ->whereNumber('ticket')
            ->name('tickets.cancel');

        // API categories tree (for form dropdown)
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
        // Dashboard agent
        Route::get('/dashboard', [\App\Http\Controllers\Agent\AgentDashboardController::class, 'index'])
            ->name('dashboard');

        // letakkan 'manual' sebelum wildcard {ticket}
        Route::get('/tickets', [\App\Http\Controllers\Agent\AgentTicketController::class, 'index'])
            ->name('tickets.index');

        Route::get('/tickets/manual', [\App\Http\Controllers\Agent\AgentTicketController::class, 'manualList'])
            ->name('tickets.manual');

        Route::get('/tickets/{ticket}/manual-assign', [\App\Http\Controllers\Agent\AgentTicketController::class, 'manualAssign'])
            ->whereNumber('ticket')->name('tickets.manual-assign');

        Route::get('/tickets/{ticket}', [\App\Http\Controllers\Agent\AgentTicketController::class, 'show'])
            ->whereNumber('ticket')->name('tickets.show');

        Route::post('/tickets/{ticket}/assign', [\App\Http\Controllers\Agent\AgentTicketController::class, 'storeAssign'])
            ->whereNumber('ticket')->name('tickets.assign');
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
            ->whereNumber('ticket')->name('tickets.show');

        // NEW: Konfirmasi (NEW -> ON_GOING)
        Route::post('/tickets/{ticket}/confirm', [TechnicianTicketController::class, 'confirm'])
            ->whereNumber('ticket')->name('tickets.confirm');

        // Update hanya status (priority TIDAK bisa diubah)
        Route::put('/tickets/{ticket}', [TechnicianTicketController::class, 'update'])
            ->whereNumber('ticket')->name('tickets.update');

        Route::post('/tickets/{ticket}/reply', [TechnicianTicketController::class, 'reply'])
            ->whereNumber('ticket')->name('tickets.reply');
    });



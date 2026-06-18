<?php

use App\Http\Controllers\Admin\AssignmentController;
use App\Http\Controllers\Admin\AssetController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DepartmentController;
use App\Http\Controllers\Admin\LicenseController;
use App\Http\Controllers\Admin\LocationController;
use App\Http\Controllers\Admin\MaintenanceController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\RequestController as AdminRequestController;
use App\Http\Controllers\Admin\VendorController;
use App\Http\Controllers\Employee\RequestController as EmployeeRequestController;
use App\Http\Controllers\Manager\RequestApprovalController as ManagerRequestController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->intended('/dashboard')
        : redirect()->to('/login');
});

Route::get('/dashboard', function () {
    $user = auth()->user();

    if ($user->hasRole('super-admin') || $user->hasRole('admin')) {
        return redirect()->route('admin.dashboard');
    }

    if ($user->hasRole('manager')) {
        return redirect()->route('manager.dashboard');
    }

    return redirect()->route('employee.dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'verified', 'role:super-admin,admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [App\Http\Controllers\Admin\DashboardController::class, 'index'])->name('dashboard');
        Route::resource('categories', CategoryController::class)->except('show');
        Route::resource('locations', LocationController::class)->except('show');
        Route::resource('vendors', VendorController::class)->except('show');
        Route::resource('departments', DepartmentController::class)->except('show');
        Route::resource('users', UserController::class)->except('show');
        Route::resource('assets', AssetController::class);
        Route::get('/assets/{asset}/qr', [AssetController::class, 'downloadQr'])->name('assets.qr');
        Route::resource('assignments', AssignmentController::class);
        Route::put('/assignments/{assignment}/return', [AssignmentController::class, 'returnAsset'])->name('assignments.return');
        Route::resource('licenses', LicenseController::class);
        Route::post('/licenses/{license}/assign', [LicenseController::class, 'assignUser'])->name('licenses.assign');
        Route::delete('/licenses/{license}/assignments/{assignment}', [LicenseController::class, 'revokeUser'])->name('licenses.revoke');
        Route::resource('maintenances', MaintenanceController::class);
        Route::resource('requests', AdminRequestController::class)->only(['index', 'show']);
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::post('/reports/assets', [ReportController::class, 'exportAssets'])->name('reports.assets');
        Route::post('/reports/assets/pdf', [ReportController::class, 'exportAssetsPdf'])->name('reports.assets-pdf');
        Route::post('/reports/activities', [ReportController::class, 'exportActivities'])->name('reports.activities');
        Route::get('/activity-logs', [App\Http\Controllers\Admin\ActivityLogController::class, 'index'])->name('activity-logs.index');
    });

Route::middleware(['auth', 'verified', 'role:super-admin,manager'])
    ->prefix('manager')
    ->name('manager.')
    ->group(function () {
        Route::get('/dashboard', [App\Http\Controllers\Manager\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/requests', [ManagerRequestController::class, 'index'])->name('requests.index');
        Route::get('/requests/{assetRequest}', [ManagerRequestController::class, 'show'])->name('requests.show');
        Route::put('/requests/{assetRequest}/approve', [ManagerRequestController::class, 'approve'])->name('requests.approve');
        Route::put('/requests/{assetRequest}/reject', [ManagerRequestController::class, 'reject'])->name('requests.reject');
    });

Route::middleware(['auth', 'verified', 'role:employee'])
    ->prefix('employee')
    ->name('employee.')
    ->group(function () {
        Route::get('/dashboard', [App\Http\Controllers\Employee\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/requests', [EmployeeRequestController::class, 'index'])->name('requests.index');
        Route::get('/requests/create', [EmployeeRequestController::class, 'create'])->name('requests.create');
        Route::post('/requests', [EmployeeRequestController::class, 'store'])->name('requests.store');
        Route::get('/requests/{assetRequest}', [EmployeeRequestController::class, 'show'])->name('requests.show');
        Route::put('/requests/{assetRequest}/cancel', [EmployeeRequestController::class, 'cancel'])->name('requests.cancel');
    });

require __DIR__.'/auth.php';

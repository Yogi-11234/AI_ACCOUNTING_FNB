<?php


use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\EmployeeController;
use App\Http\Controllers\Api\OrganizationalUnitController;
use App\Http\Controllers\Api\OutletController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\UserActivityLogController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    // Public Authentication & Recovery Routes
    Route::prefix('auth')->group(function (): void {
        Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1');
        Route::post('forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:5,1');
        Route::post('reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:5,1');
    });

    // Authenticated Self-Service Routes (accessible even when must_change_password = true)
    Route::middleware(['auth:sanctum', 'active.user'])->prefix('auth')->group(function (): void {
        Route::get('me', [AuthController::class, 'me']);
        Route::post('logout', [AuthController::class, 'logout']);
        Route::post('change-password', [AuthController::class, 'changePassword']);
    });

    // Protected Operational & Access Management Routes
    Route::middleware(['auth:sanctum', 'active.user', 'password.changed'])->group(function (): void {
        // Outlets (from BP-TEST-001, now secured by auth + policy + org scope)
        Route::apiResource('outlets', OutletController::class);

        // Organization Structure
        Route::get('departments', [OrganizationalUnitController::class, 'departments']);
        Route::get('positions', [OrganizationalUnitController::class, 'positions']);
        Route::apiResource('organizational-units', OrganizationalUnitController::class)
            ->only(['index', 'store', 'show', 'update']);

        // Employees & Transfers
        Route::apiResource('employees', EmployeeController::class)
            ->only(['index', 'store', 'show', 'update']);
        Route::post('employees/{employee}/transfer', [EmployeeController::class, 'transfer']);
        Route::post('employees/{employee}/deactivate', [EmployeeController::class, 'deactivate']);
        Route::post('employees/{employee}/reactivate', [EmployeeController::class, 'reactivate']);

        // User Account Management
        Route::apiResource('users', UserController::class)
            ->only(['index', 'store', 'show', 'update']);
        Route::put('users/{user}/roles', [UserController::class, 'syncRoles']);
        Route::put('users/{user}/organizations', [UserController::class, 'syncOrganizations']);
        Route::post('users/{user}/reset-password', [UserController::class, 'resetPassword']);
        Route::post('users/{user}/deactivate', [UserController::class, 'deactivate']);
        Route::post('users/{user}/reactivate', [UserController::class, 'reactivate']);

        // Roles & Permissions
        Route::apiResource('roles', RoleController::class)
            ->only(['index', 'store', 'show', 'update']);
        Route::put('roles/{role}/permissions', [RoleController::class, 'syncPermissions']);
        Route::get('permissions', [RoleController::class, 'permissions']);

        // Audit Logs
        Route::get('audit-logs', [UserActivityLogController::class, 'index']);
        Route::get('audit-logs/{userActivityLog}', [UserActivityLogController::class, 'show']);
    });
});

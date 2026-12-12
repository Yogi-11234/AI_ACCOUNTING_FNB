<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\EmployeeController;
use App\Http\Controllers\Api\IngredientController;
use App\Http\Controllers\Api\OrganizationalUnitController;
use App\Http\Controllers\Api\OutletController;
use App\Http\Controllers\Api\PaymentTermController;
use App\Http\Controllers\Api\ProductCategoryController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\UnitConversionController;
use App\Http\Controllers\Api\UnitOfMeasurementController;
use App\Http\Controllers\Api\UserActivityLogController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\VendorAddressController;
use App\Http\Controllers\Api\VendorBankAccountController;
use App\Http\Controllers\Api\VendorCategoryController;
use App\Http\Controllers\Api\VendorContactController;
use App\Http\Controllers\Api\VendorController;
use App\Http\Controllers\Api\VendorDocumentController;
use App\Http\Controllers\Api\VendorTaxProfileController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    // Public Authentication & Recovery Routes (BP-002)
    Route::prefix('auth')->group(function (): void {
        Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1');
        Route::post('forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:5,1');
        Route::post('reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:5,1');
    });

    // Authenticated Self-Service Routes (BP-002)
    Route::middleware(['auth:sanctum', 'active.user'])->prefix('auth')->group(function (): void {
        Route::get('me', [AuthController::class, 'me']);
        Route::post('logout', [AuthController::class, 'logout']);
        Route::post('change-password', [AuthController::class, 'changePassword']);
    });

    // Protected Operational & Master Data Routes
    Route::middleware(['auth:sanctum', 'active.user', 'password.changed'])->group(function (): void {
        // Outlets (BP-001 + BP-002)
        Route::apiResource('outlets', OutletController::class);

        // Organization Structure (BP-002)
        Route::get('departments', [OrganizationalUnitController::class, 'departments']);
        Route::get('positions', [OrganizationalUnitController::class, 'positions']);
        Route::apiResource('organizational-units', OrganizationalUnitController::class)
            ->only(['index', 'store', 'show', 'update']);

        // Employees & Transfers (BP-002)
        Route::apiResource('employees', EmployeeController::class)
            ->only(['index', 'store', 'show', 'update']);
        Route::post('employees/{employee}/transfer', [EmployeeController::class, 'transfer']);
        Route::post('employees/{employee}/deactivate', [EmployeeController::class, 'deactivate']);
        Route::post('employees/{employee}/reactivate', [EmployeeController::class, 'reactivate']);

        // User Account Management (BP-002)
        Route::apiResource('users', UserController::class)
            ->only(['index', 'store', 'show', 'update']);
        Route::put('users/{user}/roles', [UserController::class, 'syncRoles']);
        Route::put('users/{user}/organizations', [UserController::class, 'syncOrganizations']);
        Route::post('users/{user}/reset-password', [UserController::class, 'resetPassword']);
        Route::post('users/{user}/deactivate', [UserController::class, 'deactivate']);
        Route::post('users/{user}/reactivate', [UserController::class, 'reactivate']);

        // Roles & Permissions (BP-002)
        Route::apiResource('roles', RoleController::class)
            ->only(['index', 'store', 'show', 'update']);
        Route::put('roles/{role}/permissions', [RoleController::class, 'syncPermissions']);
        Route::get('permissions', [RoleController::class, 'permissions']);

        // Audit Logs (BP-002)
        Route::get('audit-logs', [UserActivityLogController::class, 'index']);
        Route::get('audit-logs/{userActivityLog}', [UserActivityLogController::class, 'show']);

        // Vendor Master Data Management (BP-003)
        Route::apiResource('payment-terms', PaymentTermController::class)
            ->only(['index', 'store', 'show', 'update']);
        Route::apiResource('vendor-categories', VendorCategoryController::class)
            ->only(['index', 'store', 'show', 'update']);

        Route::apiResource('vendors', VendorController::class);
        Route::patch('vendors/{vendor}/status', [VendorController::class, 'updateStatus']);
        Route::patch('vendors/{vendor}/payment-term', [VendorController::class, 'assignPaymentTerm']);
        Route::get('vendors/{vendor}/audit-logs', [VendorController::class, 'auditLogs']);

        Route::apiResource('vendors.contacts', VendorContactController::class)
            ->only(['index', 'store', 'update', 'destroy']);
        Route::apiResource('vendors.addresses', VendorAddressController::class)
            ->only(['index', 'store', 'update', 'destroy']);
        Route::apiResource('vendors.bank-accounts', VendorBankAccountController::class)
            ->only(['index', 'store', 'update', 'destroy']);
        Route::post('vendors/{vendor}/bank-accounts/{bank_account}/verify', [VendorBankAccountController::class, 'verify']);

        Route::get('vendors/{vendor}/tax-profile', [VendorTaxProfileController::class, 'show']);
        Route::put('vendors/{vendor}/tax-profile', [VendorTaxProfileController::class, 'upsert']);

        Route::get('vendors/{vendor}/documents', [VendorDocumentController::class, 'index']);
        Route::post('vendors/{vendor}/documents', [VendorDocumentController::class, 'store']);
        Route::get('vendors/{vendor}/documents/{document}/download', [VendorDocumentController::class, 'download']);
        Route::delete('vendors/{vendor}/documents/{document}', [VendorDocumentController::class, 'destroy']);

        // Product & Ingredient Master Data (BP-004)
        Route::apiResource('product-categories', ProductCategoryController::class)
            ->only(['index', 'store', 'show', 'update']);
        Route::apiResource('units-of-measurement', UnitOfMeasurementController::class)
            ->only(['index', 'store', 'show', 'update']);

        Route::post('unit-conversions/calculate', [UnitConversionController::class, 'calculate']);
        Route::apiResource('unit-conversions', UnitConversionController::class)
            ->only(['index', 'store', 'show', 'update', 'destroy']);

        Route::apiResource('products', ProductController::class);
        Route::patch('products/{product}/status', [ProductController::class, 'updateStatus']);
        Route::put('products/{product}/vendors', [ProductController::class, 'syncVendors']);
        Route::get('products/{product}/audit-logs', [ProductController::class, 'auditLogs']);

        Route::apiResource('ingredients', IngredientController::class)
            ->only(['index', 'store', 'show', 'update']);
        Route::patch('ingredients/{ingredient}/status', [IngredientController::class, 'updateStatus']);
    });
});

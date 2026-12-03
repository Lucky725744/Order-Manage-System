<?php

use App\Http\Controllers\Api\AuditLogController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\InventoryMovementController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\OrderNoteController;
use App\Http\Controllers\Api\PermissionController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

Route::post('login', [AuthController::class, 'login'])->middleware('throttle:5,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('logout', [AuthController::class, 'logout']);
    Route::get('me', [AuthController::class, 'me']);

    Route::apiResource('users', UserController::class)->middleware('can:users.manage');
    Route::apiResource('roles', RoleController::class)->middleware('can:roles.manage');
    Route::apiResource('permissions', PermissionController::class)->middleware('can:permissions.manage');
    Route::get('customers', [CustomerController::class, 'index'])->middleware('can:orders.view');
    Route::post('customers', [CustomerController::class, 'store'])->middleware('can:customers.manage');
    Route::get('customers/{customer}', [CustomerController::class, 'show'])->middleware('can:orders.view');
    Route::put('customers/{customer}', [CustomerController::class, 'update'])->middleware('can:customers.manage');
    Route::patch('customers/{customer}', [CustomerController::class, 'update'])->middleware('can:customers.manage');
    Route::delete('customers/{customer}', [CustomerController::class, 'destroy'])->middleware('can:customers.manage');
    Route::get('products', [ProductController::class, 'index'])->middleware('can:orders.view');
    Route::post('products', [ProductController::class, 'store'])->middleware('can:products.manage');
    Route::get('products/{product}', [ProductController::class, 'show'])->middleware('can:orders.view');
    Route::put('products/{product}', [ProductController::class, 'update'])->middleware('can:products.manage');
    Route::patch('products/{product}', [ProductController::class, 'update'])->middleware('can:products.manage');
    Route::delete('products/{product}', [ProductController::class, 'destroy'])->middleware('can:products.manage');

    Route::get('orders', [OrderController::class, 'index'])->middleware('can:orders.view');
    Route::post('orders', [OrderController::class, 'store'])->middleware('can:orders.create');
    Route::get('orders/{order}', [OrderController::class, 'show'])->middleware('can:orders.view');
    Route::put('orders/{order}', [OrderController::class, 'update'])->middleware('can:orders.update');
    Route::patch('orders/{order}', [OrderController::class, 'update'])->middleware('can:orders.update');
    Route::delete('orders/{order}', [OrderController::class, 'destroy'])->middleware('can:orders.delete');
    Route::post('orders/{order}/status', [OrderController::class, 'changeStatus'])->middleware('can:orders.change-status');
    Route::post('orders/{order}/assign', [OrderController::class, 'assign'])->middleware('can:orders.assign');

    Route::get('orders/{order}/notes', [OrderNoteController::class, 'index'])->middleware('can:orders.view');
    Route::post('orders/{order}/notes', [OrderNoteController::class, 'store'])->middleware('can:orders.add-notes');
    Route::get('products/{product}/inventory-movements', [InventoryMovementController::class, 'index'])->middleware('can:products.manage');
    Route::post('products/{product}/inventory-adjustments', [InventoryMovementController::class, 'storeAdjustment'])->middleware('can:inventory.adjust');
    Route::get('audit-logs', [AuditLogController::class, 'index'])->middleware('can:audit-logs.view');
    Route::get('audit-logs/{auditLog}', [AuditLogController::class, 'show'])->middleware('can:audit-logs.view');
});

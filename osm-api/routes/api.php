<?php

use App\Http\Controllers\Api\AuditLogController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\InventoryMovementController;
use App\Http\Controllers\Api\MetaController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\OrderActivityController;
use App\Http\Controllers\Api\OrderNoteController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\PermissionController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

Route::post('login', [AuthController::class, 'login'])->middleware('throttle:5,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('logout', [AuthController::class, 'logout']);
    Route::get('me', [AuthController::class, 'me']);
    Route::get('meta/options', MetaController::class);
    Route::get('dashboard', DashboardController::class)->middleware('can:can-view-orders');
    Route::get('notifications', [NotificationController::class, 'index']);
    Route::patch('notifications/read-all', [NotificationController::class, 'markAllRead']);
    Route::patch('notifications/{notification}/read', [NotificationController::class, 'markRead']);

    Route::apiResource('users', UserController::class)->middleware('can:can-manage-users');
    Route::apiResource('roles', RoleController::class)->middleware('can:can-manage-roles');
    Route::apiResource('permissions', PermissionController::class)->middleware('can:can-manage-permissions');
    Route::get('customers', [CustomerController::class, 'index'])->middleware('can:can-view-orders');
    Route::post('customers', [CustomerController::class, 'store'])->middleware('can:can-manage-customers');
    Route::get('customers/{customer}', [CustomerController::class, 'show'])->middleware('can:can-view-orders');
    Route::put('customers/{customer}', [CustomerController::class, 'update'])->middleware('can:can-manage-customers');
    Route::patch('customers/{customer}', [CustomerController::class, 'update'])->middleware('can:can-manage-customers');
    Route::delete('customers/{customer}', [CustomerController::class, 'destroy'])->middleware('can:can-manage-customers');
    Route::get('products', [ProductController::class, 'index'])->middleware('can:can-view-orders');
    Route::post('products', [ProductController::class, 'store'])->middleware('can:can-manage-products');
    Route::get('products/{product}', [ProductController::class, 'show'])->middleware('can:can-view-orders');
    Route::put('products/{product}', [ProductController::class, 'update'])->middleware('can:can-manage-products');
    Route::patch('products/{product}', [ProductController::class, 'update'])->middleware('can:can-manage-products');
    Route::delete('products/{product}', [ProductController::class, 'destroy'])->middleware('can:can-manage-products');

    Route::get('orders', [OrderController::class, 'index'])->middleware('can:can-view-orders');
    Route::get('orders/statuses', [OrderController::class, 'statuses'])->middleware('can:can-view-orders');
    Route::get('orders/assignees', [OrderController::class, 'assignees'])->middleware('can:can-view-orders');
    Route::post('orders', [OrderController::class, 'store'])->middleware('can:can-create-orders');
    Route::get('orders/{order}', [OrderController::class, 'show'])->middleware('can:can-view-orders');
    Route::put('orders/{order}', [OrderController::class, 'update'])->middleware('can:can-update-orders');
    Route::patch('orders/{order}', [OrderController::class, 'update'])->middleware('can:can-update-orders');
    Route::delete('orders/{order}', [OrderController::class, 'destroy'])->middleware('can:can-delete-orders');
    Route::post('orders/{order}/status', [OrderController::class, 'changeStatus'])->middleware('can:can-change-order-status');
    Route::post('orders/{order}/return', [OrderController::class, 'returnOrder'])->middleware('can:can-change-order-status');
    Route::post('orders/{order}/assign', [OrderController::class, 'assign'])->middleware('can:can-assign-orders');

    Route::get('orders/{order}/notes', [OrderNoteController::class, 'index'])->middleware('can:can-view-orders');
    Route::post('orders/{order}/notes', [OrderNoteController::class, 'store'])->middleware('can:can-add-order-notes');
    Route::get('orders/{order}/activity', [OrderActivityController::class, 'index'])->middleware('can:can-view-orders');
    Route::get('products/{product}/inventory-movements', [InventoryMovementController::class, 'index'])->middleware('can:can-manage-products');
    Route::post('products/{product}/inventory-adjustments', [InventoryMovementController::class, 'storeAdjustment'])->middleware('can:can-adjust-inventory');
    Route::get('audit-logs', [AuditLogController::class, 'index'])->middleware('can:can-view-audit-logs');
    Route::get('audit-logs/{auditLog}', [AuditLogController::class, 'show'])->middleware('can:can-view-audit-logs');
});

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\InventoryService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class InventoryMovementController extends Controller
{
    public function index(Product $product)
    {
        return ApiResponse::success($product->inventoryMovements()->latest()->paginate(50), 'Inventory movements retrieved successfully');
    }

    public function storeAdjustment(Request $request, Product $product, InventoryService $inventoryService)
    {
        $data = $this->validateRequest($request, [
            'quantity_delta' => ['required', 'numeric', 'decimal:0,3', 'not_in:0'],
            'reason' => ['required', 'string', 'max:255'],
        ]);
        $movement = $inventoryService->adjust($product, (string) $data['quantity_delta'], $data['reason']);
        return ApiResponse::success($movement->load('product'), 'Stock adjusted successfully', 201);
    }
}

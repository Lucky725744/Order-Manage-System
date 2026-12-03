<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\AuditLogService;
use App\Services\InventoryService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly InventoryService $inventoryService,
    ) {}

    public function index(Request $request)
    {
        $products = Product::query()
            ->when($request->filled('search'), fn ($query) => $query->where(function ($query) use ($request) {
                $term = '%'.$request->string('search')->trim().'%';
                $query->where('name', 'like', $term)->orWhere('sku', 'like', $term);
            }))
            ->when($request->has('is_active'), fn ($query) => $query->where('is_active', $request->boolean('is_active')))
            ->orderBy('name')->paginate(max(1, min($request->integer('per_page', 15), 100)));

        return ApiResponse::success($products, 'Products retrieved successfully');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'sku' => ['required', 'string', 'max:255', 'unique:products,sku'], 'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'], 'unit_price' => ['required', 'numeric', 'min:0'],
            'currency' => ['sometimes', 'string', 'size:3'], 'stock_quantity' => ['sometimes', 'numeric', 'decimal:0,3', 'min:0'], 'is_active' => ['sometimes', 'boolean'],
        ]);
        $data['created_by'] = $data['updated_by'] = auth()->id();
        $initialStock = (int) round((float) ($data['stock_quantity'] ?? 0) * 1000);
        $product = DB::transaction(function () use ($data, $initialStock) {
            $product = Product::create($data);
            $this->inventoryService->recordInitialStock($product, $initialStock);
            $this->auditLogService->record($product, 'product.created', null, $product->only(['sku', 'name', 'unit_price', 'currency', 'stock_quantity', 'is_active']));

            return $product;
        });

        return ApiResponse::success($product, 'Product created successfully', 201);
    }

    public function show(Product $product)
    {
        return ApiResponse::success($product, 'Product retrieved successfully');
    }

    public function update(Request $request, Product $product)
    {
        $data = $request->validate([
            'sku' => ['sometimes', 'required', 'string', 'max:255', Rule::unique('products', 'sku')->ignore($product->id)],
            'name' => ['sometimes', 'required', 'string', 'max:255'], 'description' => ['sometimes', 'nullable', 'string'],
            'unit_price' => ['sometimes', 'required', 'numeric', 'min:0'], 'currency' => ['sometimes', 'string', 'size:3'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        $data['updated_by'] = auth()->id();
        $product = DB::transaction(function () use ($product, $data) {
            $before = $product->only(['sku', 'name', 'unit_price', 'currency', 'stock_quantity', 'is_active']);
            $product->update($data);
            $this->auditLogService->record($product, 'product.updated', $before, $product->only(array_keys($before)));

            return $product;
        });

        return ApiResponse::success($product, 'Product updated successfully');
    }

    public function destroy(Product $product)
    {
        DB::transaction(function () use ($product) {
            $before = $product->only(['is_active']);
            $product->is_active = false;
            $product->deleted_by = $product->updated_by = auth()->id();
            $product->save();
            $product->delete();
            $this->auditLogService->record($product, 'product.deleted', $before, ['is_active' => false]);
        });

        return ApiResponse::success(null, 'Product deactivated successfully');
    }
}

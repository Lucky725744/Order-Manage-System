<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\AuditLogService;
use App\Services\InventoryService;
use App\Services\SystemOptionsService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly InventoryService $inventoryService,
        private readonly SystemOptionsService $systemOptionsService,
    ) {}

    public function index(Request $request)
    {
        $this->validateRequest($request, [
            'search' => ['sometimes', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
            'stock_status' => ['sometimes', Rule::in(['low_stock', 'in_stock'])],
            'sort_by' => ['sometimes', Rule::in(['sku', 'name', 'unit_price', 'stock_quantity'])],
            'sort_dir' => ['sometimes', Rule::in(['asc', 'desc'])],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $products = Product::query()
            ->when($request->filled('search'), fn ($query) => $query->where(function ($query) use ($request) {
                $term = '%'.$request->string('search')->trim().'%';
                $query->where('name', 'like', $term)->orWhere('sku', 'like', $term);
            }))
            ->when($request->has('is_active'), fn ($query) => $query->where('is_active', $request->boolean('is_active')))
            ->when($request->input('stock_status') === 'low_stock', fn ($query) => $query->where('stock_quantity', '<=', Product::LOW_STOCK_THRESHOLD))
            ->when($request->input('stock_status') === 'in_stock', fn ($query) => $query->where('stock_quantity', '>', Product::LOW_STOCK_THRESHOLD))
            ->orderBy($request->input('sort_by', 'name'), $request->input('sort_dir', 'asc'))
            ->paginate($request->integer('per_page', 15));

        return ApiResponse::success($products, 'Products retrieved successfully');
    }

    public function store(Request $request)
    {
        $data = $this->validateProduct($request);
        $data['currency'] = $this->systemOptionsService->currencyCode();
        $data['created_by'] = $data['updated_by'] = auth()->id();
        $initialStock = (int) round((float) ($data['stock_quantity'] ?? 0) * 1000);
        $product = DB::transaction(function () use ($data, $initialStock) {
            $data['sku'] = $this->generateSku($data['name'] ?? null);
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
        $data = $this->validateProduct($request, true);
        unset($data['stock_quantity']);
        $data['currency'] = $this->systemOptionsService->currencyCode();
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

    private function validateProduct(Request $request, bool $isUpdate = false): array
    {
        if ($isUpdate) {
            return $this->validateRequest($request, [
                'name' => ['sometimes', 'required', 'string', 'max:255'],
                'description' => ['sometimes', 'nullable', 'string'],
                'unit_price' => ['sometimes', 'required', 'numeric', 'min:0'],
                'is_active' => ['sometimes', 'required', 'boolean'],
                'stock_quantity' => ['sometimes', 'numeric', 'decimal:0,3', 'min:0'],
            ]);
        }

        return $this->validateRequest($request, [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['present', 'nullable', 'string'],
            'unit_price' => ['required', 'numeric', 'min:0'],
            'is_active' => ['required', 'boolean'],
            'stock_quantity' => ['required', 'numeric', 'decimal:0,3', 'min:0'],
        ]);
    }

    private function generateSku(?string $name = null): string
    {
        $prefix = $this->buildSkuPrefix($name);
        $basePrefix = "SKU-{$prefix}-";

        $skus = Product::query()
            ->withTrashed()
            ->where('sku', 'like', $basePrefix . '%')
            ->lockForUpdate()
            ->pluck('sku');

        $maxSequence = $skus
            ->map(function (string $sku) use ($basePrefix): int {
                $suffix = Str::afterLast($sku, '-');

                return Str::startsWith($sku, $basePrefix) && ctype_digit($suffix)
                    ? (int) $suffix
                    : 0;
            })
            ->max() ?? 0;

        return sprintf('%s%06d', $basePrefix, $maxSequence + 1);
    }

    private function buildSkuPrefix(?string $name): string
    {
        if (! filled($name)) {
            return 'PRD';
        }

        $clean = preg_replace('/[^A-Za-z0-9]/', '', Str::ascii($name)) ?? '';
        $code = Str::upper(Str::substr($clean, 0, 3));

        return str_pad($code, 3, 'X');
    }
}

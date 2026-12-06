<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ProductIndexRequest;
use App\Http\Requests\Api\StoreProductRequest;
use App\Http\Requests\Api\UpdateProductRequest;
use App\Http\Resources\Api\ProductResource;
use App\Models\Product;
use App\Models\IdentifierSequence;
use App\Services\InventoryService;
use App\Services\IdentifierSequenceService;
use App\Services\SystemOptionsService;
use App\Support\ApiResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function __construct(
        private readonly InventoryService $inventoryService,
        private readonly SystemOptionsService $systemOptionsService,
        private readonly IdentifierSequenceService $sequences,
    ) {}

    public function index(ProductIndexRequest $request)
    {
        $filters = $request->validated();

        $products = Product::query()
            ->when(! empty($filters['search']), fn ($query) => $query->where(function ($query) use ($filters) {
                $term = '%'.trim($filters['search']).'%';
                $query->where('name', 'like', $term)->orWhere('sku', 'like', $term);
            }))
            ->when(array_key_exists('is_active', $filters), fn ($query) => $query->where('is_active', $filters['is_active']))
            ->when(($filters['stock_status'] ?? null) === 'low_stock', fn ($query) => $query->where('stock_quantity', '<=', Product::LOW_STOCK_THRESHOLD))
            ->when(($filters['stock_status'] ?? null) === 'in_stock', fn ($query) => $query->where('stock_quantity', '>', Product::LOW_STOCK_THRESHOLD))
            ->orderBy($filters['sort_by'] ?? 'name', $filters['sort_dir'] ?? 'asc')
            ->orderBy('id', $filters['sort_dir'] ?? 'asc')
            ->paginate($filters['per_page'] ?? 15);

        return ApiResponse::success(ProductResource::collection($products), 'Products retrieved successfully');
    }

    public function store(StoreProductRequest $request)
    {
        $data = $request->validated();
        $data['currency'] = $this->systemOptionsService->currencyCode();
        $data['created_by'] = $data['updated_by'] = auth()->id();
        $initialStock = (int) round((float) ($data['stock_quantity'] ?? 0) * 1000);
        $product = DB::transaction(function () use ($data, $initialStock) {
            $data['sku'] = $this->generateSku($data['name'] ?? null);
            $product = Product::create($data);
            $this->inventoryService->recordInitialStock($product, $initialStock);
            return $product;
        });

        return ApiResponse::success(ProductResource::make($product), 'Product created successfully', 201);
    }

    public function show(Product $product)
    {
        return ApiResponse::success(ProductResource::make($product), 'Product retrieved successfully');
    }

    public function update(UpdateProductRequest $request, Product $product)
    {
        $data = $request->validated();
        unset($data['stock_quantity']);
        $data['currency'] = $this->systemOptionsService->currencyCode();
        $data['updated_by'] = auth()->id();
        $product = DB::transaction(function () use ($product, $data) {
            $product->update($data);
            return $product;
        });

        return ApiResponse::success(ProductResource::make($product), 'Product updated successfully');
    }

    public function destroy(Product $product)
    {
        DB::transaction(function () use ($product) {
            $product->is_active = false;
            $product->deleted_by = $product->updated_by = auth()->id();
            $product->save();
            $product->delete();
        });

        return ApiResponse::success(null, 'Product deactivated successfully');
    }

    private function generateSku(?string $name = null): string
    {
        $prefix = $this->buildSkuPrefix($name);
        $basePrefix = "SKU-{$prefix}-";
        $sequenceName = 'product-sku-'.$prefix;
        $initial = 1;
        if (! IdentifierSequence::query()->whereKey($sequenceName)->exists()) {
            $latestSku = Product::withTrashed()->where('sku', 'like', $basePrefix.'%')->max('sku');
            $suffix = $latestSku ? Str::afterLast($latestSku, '-') : '';
            if (ctype_digit($suffix)) {
                $initial = (int) $suffix + 1;
            }
        }

        return sprintf('%s%06d', $basePrefix, $this->sequences->next($sequenceName, $initial));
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

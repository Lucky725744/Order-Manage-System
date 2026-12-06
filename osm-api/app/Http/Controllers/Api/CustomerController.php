<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\CustomerIndexRequest;
use App\Http\Requests\Api\StoreCustomerRequest;
use App\Http\Requests\Api\UpdateCustomerRequest;
use App\Http\Resources\Api\CustomerResource;
use App\Models\Customer;
use App\Models\IdentifierSequence;
use App\Services\SystemOptionsService;
use App\Services\IdentifierSequenceService;
use App\Support\ApiResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class CustomerController extends Controller
{
    public function __construct(
        private readonly SystemOptionsService $systemOptionsService,
        private readonly IdentifierSequenceService $sequences,
    ) {}

    public function index(CustomerIndexRequest $request)
    {
        $filters = $request->validated();

        $customers = Customer::query()
            ->when(! empty($filters['search']), fn ($query) => $query->where(function ($query) use ($filters) {
                $term = '%'.trim($filters['search']).'%';
                $query->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('mobile', 'like', $term)
                    ->orWhere('customer_number', 'like', $term);
            }))
            ->when(array_key_exists('is_active', $filters), fn ($query) => $query->where('is_active', $filters['is_active']))
            ->orderBy($filters['sort_by'] ?? 'created_at', $filters['sort_dir'] ?? 'desc')
            ->orderBy('id', $filters['sort_dir'] ?? 'desc')
            ->paginate($filters['per_page'] ?? 15);

        return ApiResponse::success(CustomerResource::collection($customers), 'Customers retrieved successfully');
    }

    public function store(StoreCustomerRequest $request)
    {
        $data = $request->validated();

        $data['mobile'] = $data['phone'] ?? null;
        unset($data['phone']);
        $data['created_by'] = $data['updated_by'] = auth()->id();

        $customer = DB::transaction(function () use ($data) {
            $data['customer_number'] = $this->generateCustomerNumber();
            $customer = Customer::create($data);
            return $customer;
        });

        return ApiResponse::success(CustomerResource::make($customer), 'Customer created successfully', 201);
    }

    public function show(Customer $customer)
    {
        $customer->loadCount([
            'orders',
            'orders as pending_orders_count' => fn (Builder $query) => $query->where('status', 'pending'),
            'orders as completed_orders_count' => fn (Builder $query) => $query->where('status', 'completed'),
            'orders as cancelled_orders_count' => fn (Builder $query) => $query->where('status', 'cancelled'),
        ])->loadSum('orders', 'total_amount')->load(['orders' => fn ($query) => $query->latest()->limit(10)]);

        $currency = $this->systemOptionsService->currencyCode();
        $totalOrderValue = $customer->orders_sum_total_amount ?? '0.00';
        $customer->setAttribute('currency', $currency);
        $customer->setAttribute('currency_symbol', $this->systemOptionsService->currencySymbol());
        $customer->setAttribute('locale', $this->systemOptionsService->locale());
        $customer->setAttribute('total_order_value', $totalOrderValue);
        $customer->setAttribute('order_value_by_currency', [[
            'currency' => $currency,
            'total' => $totalOrderValue,
        ]]);

        return ApiResponse::success(CustomerResource::make($customer), 'Customer retrieved successfully');
    }

    public function update(UpdateCustomerRequest $request, Customer $customer)
    {
        $data = $request->validated();

        if (array_key_exists('phone', $data)) {
            $data['mobile'] = $data['phone'];
            unset($data['phone']);
        }

        $data['updated_by'] = auth()->id();

        $customer = DB::transaction(function () use ($customer, $data) {
            $customer->update($data);
            return $customer;
        });

        return ApiResponse::success(CustomerResource::make($customer), 'Customer updated successfully');
    }

    public function destroy(Customer $customer)
    {
        DB::transaction(function () use ($customer) {
            $customer->is_active = false;
            $customer->deleted_by = $customer->updated_by = auth()->id();
            $customer->save();
            $customer->delete();
        });

        return ApiResponse::success(null, 'Customer deactivated successfully');
    }

    private function generateCustomerNumber(): string
    {
        $prefix = 'CUS-';
        $initial = 1;
        if (! IdentifierSequence::query()->whereKey('customer-number')->exists()) {
            $latestNumber = Customer::withTrashed()->where('customer_number', 'like', $prefix.'%')->max('customer_number');
            if ($latestNumber && preg_match('/^'.preg_quote($prefix, '/').'([0-9]+)$/', $latestNumber, $matches)) {
                $initial = (int) $matches[1] + 1;
            }
        }

        return sprintf('%s%06d', $prefix, $this->sequences->next('customer-number', $initial));
    }
}

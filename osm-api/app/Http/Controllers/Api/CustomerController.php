<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Services\AuditLogService;
use App\Services\SystemOptionsService;
use App\Support\ApiResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CustomerController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly SystemOptionsService $systemOptionsService,
    ) {}

    public function index(Request $request)
    {
        $this->validateRequest($request, [
            'search' => ['sometimes', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_by' => ['sometimes', Rule::in(['customer_number', 'name', 'created_at'])],
            'sort_dir' => ['sometimes', Rule::in(['asc', 'desc'])],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $customers = Customer::query()
            ->when($request->filled('search'), fn ($query) => $query->where(function ($query) use ($request) {
                $term = '%'.$request->string('search')->trim().'%';
                $query->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('mobile', 'like', $term)
                    ->orWhere('customer_number', 'like', $term);
            }))
            ->when($request->has('is_active'), fn ($query) => $query->where('is_active', $request->boolean('is_active')))
            ->orderBy($request->input('sort_by', 'created_at'), $request->input('sort_dir', 'desc'))
            ->paginate($request->integer('per_page', 15));

        return ApiResponse::success($customers, 'Customers retrieved successfully');
    }

    public function store(Request $request)
    {
        $data = $this->validateRequest($request, [
            'customer_number' => ['prohibited'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'billing_address' => ['nullable', 'array'],
            'shipping_address' => ['nullable', 'array'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $data['mobile'] = $data['phone'] ?? null;
        unset($data['phone']);
        $data['created_by'] = $data['updated_by'] = auth()->id();

        $customer = DB::transaction(function () use ($data) {
            $data['customer_number'] = $this->generateCustomerNumber();
            $customer = Customer::create($data);
            $this->auditLogService->record($customer, 'customer.created', null, $customer->only(['customer_number', 'name', 'email', 'mobile', 'company_name']));

            return $customer;
        });

        return ApiResponse::success($customer, 'Customer created successfully', 201);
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

        return ApiResponse::success($customer, 'Customer retrieved successfully');
    }

    public function update(Request $request, Customer $customer)
    {
        $data = $this->validateRequest($request, [
            'customer_number' => ['prohibited'],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:20'],
            'company_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'billing_address' => ['sometimes', 'nullable', 'array'],
            'shipping_address' => ['sometimes', 'nullable', 'array'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if (array_key_exists('phone', $data)) {
            $data['mobile'] = $data['phone'];
            unset($data['phone']);
        }

        $data['updated_by'] = auth()->id();

        $customer = DB::transaction(function () use ($customer, $data) {
            $before = $customer->only(['customer_number', 'name', 'email', 'mobile', 'company_name', 'is_active']);
            $customer->update($data);
            $this->auditLogService->record($customer, 'customer.updated', $before, $customer->only(array_keys($before)));

            return $customer;
        });

        return ApiResponse::success($customer, 'Customer updated successfully');
    }

    public function destroy(Customer $customer)
    {
        DB::transaction(function () use ($customer) {
            $before = $customer->only(['is_active']);
            $customer->is_active = false;
            $customer->deleted_by = $customer->updated_by = auth()->id();
            $customer->save();
            $customer->delete();
            $this->auditLogService->record($customer, 'customer.deleted', $before, ['is_active' => false]);
        });

        return ApiResponse::success(null, 'Customer deactivated successfully');
    }

    private function generateCustomerNumber(): string
    {
        $prefix = 'CUS-';

        $latestNumber = Customer::query()
            ->withTrashed()
            ->where('customer_number', 'regexp', '^'.$prefix.'[0-9]+$')
            ->lockForUpdate()
            ->orderByRaw('CAST(SUBSTRING(customer_number, ?) AS UNSIGNED) DESC', [strlen($prefix) + 1])
            ->value('customer_number');

        $nextSequence = 1;

        if ($latestNumber && preg_match('/^'.preg_quote($prefix, '/').'(\d+)$/', $latestNumber, $matches)) {
            $nextSequence = ((int) $matches[1]) + 1;
        }

        return sprintf('%s%06d', $prefix, $nextSequence);
    }
}
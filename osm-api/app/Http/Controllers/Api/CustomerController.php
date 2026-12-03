<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Services\AuditLogService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CustomerController extends Controller
{
    public function __construct(private readonly AuditLogService $auditLogService) {}

    public function index(Request $request)
    {
        $customers = Customer::query()
            ->when($request->filled('search'), fn ($query) => $query->where(function ($query) use ($request) {
                $term = '%'.$request->string('search')->trim().'%';
                $query->where('name', 'like', $term)->orWhere('email', 'like', $term)->orWhere('customer_number', 'like', $term);
            }))
            ->when($request->has('is_active'), fn ($query) => $query->where('is_active', $request->boolean('is_active')))
            ->latest('id')->paginate(max(1, min($request->integer('per_page', 15), 100)));

        return ApiResponse::success($customers, 'Customers retrieved successfully');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'customer_number' => ['required', 'string', 'max:255', 'unique:customers,customer_number'],
            'name' => ['required', 'string', 'max:255'], 'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'], 'company_name' => ['nullable', 'string', 'max:255'],
            'billing_address' => ['nullable', 'array'], 'shipping_address' => ['nullable', 'array'], 'is_active' => ['sometimes', 'boolean'],
        ]);
        $data['created_by'] = $data['updated_by'] = auth()->id();
        $customer = DB::transaction(function () use ($data) {
            $customer = Customer::create($data);
            $this->auditLogService->record($customer, 'customer.created', null, $customer->only(['customer_number', 'name', 'email', 'phone', 'company_name']));

            return $customer;
        });

        return ApiResponse::success($customer, 'Customer created successfully', 201);
    }

    public function show(Customer $customer)
    {
        $customer->loadCount('orders')->load(['orders' => fn ($query) => $query->latest()->limit(10)]);
        return ApiResponse::success($customer, 'Customer retrieved successfully');
    }

    public function update(Request $request, Customer $customer)
    {
        $data = $request->validate([
            'customer_number' => ['sometimes', 'required', 'string', 'max:255', Rule::unique('customers', 'customer_number')->ignore($customer->id)],
            'name' => ['sometimes', 'required', 'string', 'max:255'], 'email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:20'], 'company_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'billing_address' => ['sometimes', 'nullable', 'array'], 'shipping_address' => ['sometimes', 'nullable', 'array'], 'is_active' => ['sometimes', 'boolean'],
        ]);
        $data['updated_by'] = auth()->id();
        $customer = DB::transaction(function () use ($customer, $data) {
            $before = $customer->only(['customer_number', 'name', 'email', 'phone', 'company_name', 'is_active']);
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
}

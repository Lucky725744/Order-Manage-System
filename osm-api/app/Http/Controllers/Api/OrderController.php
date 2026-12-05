<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;
use App\Services\SystemOptionsService;
use App\Support\ApiResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
        private readonly SystemOptionsService $systemOptionsService,
    ) {}

    public function index(Request $request)
    {
        $this->validateRequest($request, [
            'search' => ['sometimes', 'string', 'max:255'],
            'status' => ['sometimes', Rule::in($this->systemOptionsService->orderStatusValues())],
            'priority' => ['sometimes', Rule::in($this->systemOptionsService->priorities())],
            'customer_id' => ['sometimes', 'integer', 'min:1'],
            'assigned_to' => ['sometimes', 'integer', 'min:1'],
            'date_from' => ['sometimes', 'date'],
            'date_to' => ['sometimes', 'date', 'after_or_equal:date_from'],
            'sort' => ['sometimes', Rule::in(['order_date', 'total_amount', 'status', 'priority', 'customer_id'])],
            'direction' => ['sometimes', Rule::in(['asc', 'desc'])],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $orders = Order::query()->with(['customer:id,name,email', 'assignedTo:id,name'])
            ->when(auth()->user()->hasRole('staff'), fn (Builder $query) => $query->where('assigned_to', auth()->id()))
            ->when($request->filled('search'), function (Builder $query) use ($request) {
                $term = '%'.$request->string('search')->trim().'%';
                $query->where(function (Builder $query) use ($term) {
                    $query->where('order_number', 'like', $term)
                        ->orWhereHas('customer', fn (Builder $customer) => $customer->where('name', 'like', $term)->orWhere('email', 'like', $term))
                        ->orWhereHas('assignedTo', fn (Builder $user) => $user->where('name', 'like', $term))
                        ->orWhereHas('items', fn (Builder $items) => $items->where('product_name', 'like', $term)->orWhere('sku', 'like', $term));
                });
            })
            ->when($request->filled('status'), fn (Builder $query) => $query->where('status', $request->string('status')))
            ->when($request->filled('priority'), fn (Builder $query) => $query->where('priority', $request->string('priority')))
            ->when($request->filled('customer_id'), fn (Builder $query) => $query->where('customer_id', $request->integer('customer_id')))
            ->when($request->filled('assigned_to'), fn (Builder $query) => $query->where('assigned_to', $request->integer('assigned_to')))
            ->when($request->filled('date_from'), fn (Builder $query) => $query->whereDate('order_date', '>=', $request->date('date_from')))
            ->when($request->filled('date_to'), fn (Builder $query) => $query->whereDate('order_date', '<=', $request->date('date_to')))
            ->orderBy($request->input('sort', 'order_date'), $request->input('direction', 'desc'))
            ->paginate(max(1, min($request->integer('per_page', 15), 100)));

        return ApiResponse::success($orders, 'Orders retrieved successfully');
    }

    public function assignees()
    {
        $users = User::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        return ApiResponse::success($users, 'Order assignees retrieved successfully');
    }

    public function statuses(Request $request)
    {
        return ApiResponse::success(
            $this->systemOptionsService->orderStatusesPayload($request->user()),
            'Order statuses retrieved successfully',
        );
    }

    public function store(Request $request)
    {
        $data = $this->validateRequest($request, [
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            'assigned_to' => ['nullable', 'integer', 'exists:users,id'],
            'order_date' => ['required', 'date'],
            'priority' => ['sometimes', Rule::in($this->systemOptionsService->priorities())],
            'discount_amount' => ['sometimes', 'numeric', 'decimal:0,2', 'min:0'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'distinct', 'exists:products,id'],
            'items.*.quantity' => ['required', 'numeric', 'decimal:0,3', 'gt:0', 'max:1000000'],
        ]);

        $order = $this->orderService->create($data);

        return ApiResponse::success($order->load(['customer', 'assignedTo', 'items']), 'Order created successfully', 201);
    }

    public function show(Order $order)
    {
        $this->ensureStaffAssignment($order);

        return ApiResponse::success(
            $order->load(['customer', 'assignedTo', 'items', 'statusHistories.changedBy', 'notesHistory.user']),
            'Order retrieved successfully',
        );
    }

    public function update(Request $request, Order $order)
    {
        $data = $this->validateRequest($request, [
            'customer_id' => ['sometimes', 'required', 'integer', 'exists:customers,id'],
            'assigned_to' => ['sometimes', 'nullable', 'integer', 'exists:users,id'],
            'order_date' => ['sometimes', 'required', 'date'],
            'priority' => ['sometimes', Rule::in($this->systemOptionsService->priorities())],
            'discount_amount' => ['sometimes', 'numeric', 'decimal:0,2', 'min:0'],
            'items' => ['sometimes', 'required', 'array', 'min:1'],
            'items.*.product_id' => ['required_with:items', 'integer', 'distinct', 'exists:products,id'],
            'items.*.quantity' => ['required_with:items', 'numeric', 'decimal:0,3', 'gt:0', 'max:1000000'],
        ]);

        $order = $this->orderService->update($order, $data);

        return ApiResponse::success($order->load(['customer', 'assignedTo', 'items']), 'Order updated successfully');
    }

    public function destroy(Order $order)
    {
        $this->orderService->delete($order);

        return ApiResponse::success(null, 'Order deleted successfully');
    }

    public function changeStatus(Request $request, Order $order)
    {
        $this->ensureStaffAssignment($order);
        $data = $this->validateRequest($request, [
            'status' => ['required', Rule::in($this->systemOptionsService->orderStatusValues())],
            'remarks' => ['nullable', 'string', 'max:2000'],
        ]);

        $order = $this->orderService->changeStatus($order, $data['status'], $data['remarks'] ?? null);

        return ApiResponse::success($order->load('statusHistories.changedBy'), 'Order status changed successfully');
    }

    public function assign(Request $request, Order $order)
    {
        $data = $this->validateRequest($request, ['assigned_to' => ['present', 'nullable', 'integer', 'exists:users,id']]);
        $order = $this->orderService->assign($order, $data['assigned_to']);

        return ApiResponse::success($order->load('assignedTo'), 'Order assigned successfully');
    }

    private function ensureStaffAssignment(Order $order): void
    {
        $user = auth()->user();
        if ($user->hasRole('staff') && $order->assigned_to !== $user->id) {
            abort(403, 'You may only access orders assigned to you.');
        }
    }
}

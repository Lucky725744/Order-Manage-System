<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\AssignOrderRequest;
use App\Http\Requests\Api\ChangeOrderStatusRequest;
use App\Http\Requests\Api\OrderIndexRequest;
use App\Http\Requests\Api\OrderOptionsRequest;
use App\Http\Requests\Api\StoreOrderRequest;
use App\Http\Requests\Api\UpdateOrderRequest;
use App\Http\Resources\Api\OrderResource;
use App\Http\Resources\Api\UserResource;
use App\Models\Order;
use App\Models\Customer;
use App\Models\User;
use App\Services\OrderService;
use App\Services\SystemOptionsService;
use App\Support\ApiResponse;
use App\Support\OrderStatusHelper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
        private readonly SystemOptionsService $systemOptionsService,
    ) {}

    public function index(OrderIndexRequest $request)
    {
        $filters = $request->validated();
        $orders = Order::query()->with(['customer:id,name,email', 'assignedTo:id,name'])
            ->when(OrderStatusHelper::isStaffOnly($request->user()), fn (Builder $query) => $query->where('assigned_to', $request->user()->id))
            ->when(! empty($filters['search']), function (Builder $query) use ($filters) {
                $term = '%'.trim($filters['search']).'%';
                $query->where(function (Builder $query) use ($term) {
                    $query->where('order_number', 'like', $term)
                        ->orWhereHas('customer', fn (Builder $customer) => $customer->where('name', 'like', $term)->orWhere('email', 'like', $term))
                        ->orWhereHas('assignedTo', fn (Builder $user) => $user->where('name', 'like', $term))
                        ->orWhereHas('items', fn (Builder $items) => $items->where('product_name', 'like', $term)->orWhere('sku', 'like', $term));
                });
            })
            ->when(! empty($filters['status']), fn (Builder $query) => $query->where('status', $filters['status']))
            ->when(! empty($filters['priority']), fn (Builder $query) => $query->where('priority', $filters['priority']))
            ->when(! empty($filters['customer_id']), fn (Builder $query) => $query->where('customer_id', $filters['customer_id']))
            ->when(! empty($filters['assigned_to']), fn (Builder $query) => $query->where('assigned_to', $filters['assigned_to']))
            ->when(! empty($filters['date_from']), fn (Builder $query) => $query->where('order_date', '>=', $filters['date_from'].' 00:00:00'))
            ->when(! empty($filters['date_to']), fn (Builder $query) => $query->where('order_date', '<', \Illuminate\Support\Carbon::parse($filters['date_to'])->addDay()->startOfDay()))
            ->when(($filters['sort'] ?? 'created_at') === 'customer_id', fn (Builder $query) => $query->orderBy(Customer::select('name')->whereColumn('customers.id', 'orders.customer_id'), $filters['direction'] ?? 'desc'))
            ->when(($filters['sort'] ?? 'created_at') !== 'customer_id', fn (Builder $query) => $query->orderBy($filters['sort'] ?? 'created_at', $filters['direction'] ?? 'desc'))
            ->orderBy('orders.id', $filters['direction'] ?? 'desc')
            ->paginate($filters['per_page'] ?? 15);

        return ApiResponse::success(OrderResource::collection($orders), 'Orders retrieved successfully');
    }

    public function assignees(OrderOptionsRequest $request)
    {
        $filters = $request->validated();
        $users = User::query()
            ->where('is_active', true)
            ->when(! empty($filters['search']), fn ($query) => $query->where('name', 'like', '%'.$filters['search'].'%'))
            ->orderBy('name')
            ->orderBy('id')
            ->paginate($filters['per_page'] ?? 25, ['id', 'name', 'email']);

        return ApiResponse::success(UserResource::collection($users), 'Order assignees retrieved successfully');
    }

    public function statuses(Request $request)
    {
        return ApiResponse::success(
            $this->systemOptionsService->orderStatusesPayload($request->user()),
            'Order statuses retrieved successfully',
        );
    }

    public function store(StoreOrderRequest $request)
    {
        $order = $this->orderService->create($request->validated());

        return ApiResponse::success(OrderResource::make($order->load(['customer', 'assignedTo', 'items', 'latestStatusHistory.changedBy'])), 'Order created successfully', 201);
    }

    public function show(Order $order)
    {
        $this->ensureStaffAssignment($order);

        return ApiResponse::success(
            OrderResource::make($order->load(['customer', 'assignedTo', 'items', 'latestStatusHistory.changedBy'])),
            'Order retrieved successfully',
        );
    }

    public function update(UpdateOrderRequest $request, Order $order)
    {
        $order = $this->orderService->update($order, $request->validated());

        return ApiResponse::success(OrderResource::make($order->load(['customer', 'assignedTo', 'items'])), 'Order updated successfully');
    }

    public function destroy(Order $order)
    {
        $this->orderService->delete($order);

        return ApiResponse::success(null, 'Order deleted successfully');
    }

    public function changeStatus(ChangeOrderStatusRequest $request, Order $order)
    {
        $this->ensureStaffAssignment($order);
        $data = $request->validated();

        $order = $this->orderService->changeStatus($order, $data['status'], $data['remarks'] ?? null);

        return ApiResponse::success($order->load('statusHistories.changedBy'), 'Order status changed successfully');
    }

    public function returnOrder(Request $request, Order $order)
    {
        abort_unless($request->user()?->hasRole('admin'), 403, 'Only administrators may return orders.');
        $this->ensureStaffAssignment($order);
        $data = $request->validate([
            'items' => ['sometimes', 'array', 'min:1'],
            'items.*.item_id' => ['required_with:items', 'integer', 'distinct'],
            'items.*.quantity' => ['required_with:items', 'numeric', 'gt:0'],
        ]);
        $order = $this->orderService->returnCompletedOrder($order, $data['items'] ?? []);
        return ApiResponse::success(OrderResource::make($order->load(['customer', 'assignedTo', 'items'])), 'Returned items restored to stock and refund recorded.');
    }

    public function assign(AssignOrderRequest $request, Order $order)
    {
        $data = $request->validated();
        $order = $this->orderService->assign($order, $data['assigned_to']);

        return ApiResponse::success($order->load('assignedTo'), 'Order assigned successfully');
    }

    private function ensureStaffAssignment(Order $order): void
    {
        $user = auth()->user();
        if (OrderStatusHelper::isStaffOnly($user) && $order->assigned_to !== $user->id) {
            abort(403, 'You may only access orders assigned to you.');
        }
    }
}

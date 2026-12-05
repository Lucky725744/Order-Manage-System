<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $filters = $this->validateRequest($request, [
            'filter' => ['sometimes', 'string', 'in:all,unread,read'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $notifications = $request->user()->notifications()
            ->when(($filters['filter'] ?? 'all') === 'unread', fn ($query) => $query->whereNull('read_at'))
            ->when(($filters['filter'] ?? 'all') === 'read', fn ($query) => $query->whereNotNull('read_at'))
            ->latest()
            ->paginate($filters['per_page'] ?? 15);

        return ApiResponse::success([
            'notifications' => $notifications,
            'unread_count' => $request->user()->unreadNotifications()->count(),
        ], 'Notifications retrieved successfully');
    }

    public function markRead(Request $request, string $notification)
    {
        $notification = $request->user()->notifications()->findOrFail($notification);
        $notification->markAsRead();

        return ApiResponse::success($notification, 'Notification marked as read');
    }

    public function markAllRead(Request $request)
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return ApiResponse::success(null, 'All notifications marked as read');
    }
}

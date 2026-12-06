<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;

class OrderActivityNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly string $action,
        private readonly string $title,
        private readonly string $message,
        private readonly int $orderId,
        private readonly string $orderNumber,
        private readonly string $status,
        private readonly string $priority,
    ) {
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'action' => $this->action,
            'title' => $this->title,
            'message' => $this->message,
            'order_id' => $this->orderId,
            'order_number' => $this->orderNumber,
            'status' => $this->status,
            'priority' => $this->priority,
        ];
    }
}

<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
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
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->title.': '.$this->orderNumber)
            ->greeting($this->title)
            ->line($this->message)
            ->line('Status: '.ucfirst($this->status))
            ->line('Priority: '.ucfirst($this->priority))
            ->action('View order', rtrim(config('app.frontend_url'), '/').'/orders/'.$this->orderId)
            ->line('You received this email because you are associated with this order.');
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

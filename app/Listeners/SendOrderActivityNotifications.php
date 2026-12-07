<?php

namespace App\Listeners;

use App\Events\OrderActivityOccurred;
use App\Models\User;
use App\Notifications\OrderActivityNotification;

class SendOrderActivityNotifications
{
    public function handle(OrderActivityOccurred $event): void
    {
        $recipientIds = collect($event->recipientIds)
            ->filter()
            ->unique()
            ->reject(fn (int $recipientId) => $recipientId === auth()->id());

        if ($recipientIds->isEmpty()) {
            return;
        }

        User::query()->whereIn('id', $recipientIds)->get()->each(
            fn (User $user) => $user->notify(new OrderActivityNotification(
                $event->action,
                $event->title,
                $event->message,
                $event->order->id,
                $event->order->order_number,
                $event->order->status,
                $event->order->priority,
            )),
        );
    }
}

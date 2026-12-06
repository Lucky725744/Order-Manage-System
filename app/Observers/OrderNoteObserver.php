<?php

namespace App\Observers;

use App\Models\OrderNote;
use App\Services\AuditLogService;

class OrderNoteObserver
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    /**
     * Handle the OrderNote "created" event.
     */
    public function created(OrderNote $orderNote): void
    {
        $this->auditLogService->record(
            $orderNote,
            'order.note_added',
            null,
            [
                'order_id' => $orderNote->order_id,
                'body' => $orderNote->body,
            ],
        );
    }

    /**
     * Handle the OrderNote "updated" event.
     */
    public function updated(OrderNote $orderNote): void
    {
        if ($orderNote->isDeleting ?? false) {
            return;
        }

        if (! $orderNote->wasChanged('body')) {
            return;
        }

        $this->auditLogService->record(
            $orderNote,
            'order.note_updated',
            ['body' => $orderNote->getOriginal('body')],
            ['body' => $orderNote->body],
        );
    }

    /**
     * Handle the OrderNote "deleted" event.
     */
    public function deleted(OrderNote $orderNote): void
    {
        $this->auditLogService->record(
            $orderNote,
            'order.note_deleted',
            ['body' => $orderNote->body],
            null,
        );
    }

    /**
     * Handle the OrderNote "restored" event.
     */
    public function restored(OrderNote $orderNote): void
    {
        //
    }

    /**
     * Handle the OrderNote "force deleted" event.
     */
    public function forceDeleted(OrderNote $orderNote): void
    {
        //
    }
}
<?php

namespace App\Services;

use App\Models\User;
use App\Support\OrderStatusHelper;

class SystemOptionsService
{
    public function all(?User $user = null): array
    {
        return [
            'currency' => $this->currency(),
            'tax_rate' => (float) config('oms.tax_rate', 0),
            'current_date' => now(config('app.timezone'))->toDateString(),
            'statuses' => [
                'orders' => OrderStatusHelper::orderStatuses(),
                'entities' => OrderStatusHelper::entityStatuses(),
                'priorities' => OrderStatusHelper::priorities(),
                'transitions' => OrderStatusHelper::transitions($user),
            ],
        ];
    }

    public function orderStatusesPayload(?User $user = null): array
    {
        return [
            'statuses' => OrderStatusHelper::orderStatuses(),
            'priorities' => OrderStatusHelper::priorities(),
            'transitions' => OrderStatusHelper::transitions($user),
        ];
    }

    public function currency(): array
    {
        return [
            'code' => $this->currencyCode(),
            'symbol' => $this->currencySymbol(),
            'locale' => $this->locale(),
        ];
    }

    public function currencyCode(): string
    {
        return strtoupper((string) config('oms.currency', 'INR'));
    }

    public function currencySymbol(): string
    {
        return (string) config('oms.currency_symbol', '₹');
    }

    public function locale(): string
    {
        return (string) config('oms.locale', 'en-IN');
    }

    public function orderStatusValues(): array
    {
        return OrderStatusHelper::orderStatusValues();
    }

    public function priorities(): array
    {
        return OrderStatusHelper::priorityValues();
    }

    public function allowedNextStatuses(string $status, ?User $user = null): array
    {
        return OrderStatusHelper::allowedNextStatuses($status, $user);
    }
}

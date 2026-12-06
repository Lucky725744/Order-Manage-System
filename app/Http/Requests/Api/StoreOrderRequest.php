<?php

namespace App\Http\Requests\Api;

use App\Services\SystemOptionsService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $options = app(SystemOptionsService::class);

        return [
            'customer_id' => ['required', 'integer', Rule::exists('customers', 'id')->where('is_active', true)],
            'assigned_to' => ['nullable', 'integer', Rule::exists('users', 'id')->where('is_active', true)],
            'order_date' => ['required', 'date', 'after_or_equal:today'],
            'priority' => ['sometimes', Rule::in($options->priorities())],
            'discount_amount' => ['sometimes', 'numeric', 'decimal:0,2', 'min:0'],
            'tax_rate' => ['sometimes', 'numeric', 'decimal:0,4', 'min:0', 'max:100'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'distinct', Rule::exists('products', 'id')->where('is_active', true)],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'notes' => [Rule::prohibitedIf(fn () => ! $this->user()?->can('can-add-order-notes')), 'sometimes', 'nullable', 'string', 'max:10000'],
        ];
    }
}

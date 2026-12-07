<?php

namespace App\Http\Requests\Api;

use App\Services\SystemOptionsService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $options = app(SystemOptionsService::class);

        return [
            'customer_id' => ['sometimes', 'required', 'integer', Rule::exists('customers', 'id')->where('is_active', true)],
            'assigned_to' => ['sometimes', 'nullable', 'integer', Rule::exists('users', 'id')->where('is_active', true)],
            'order_date' => ['sometimes', 'required', 'date'],
            'priority' => ['sometimes', Rule::in($options->priorities())],
            'discount_amount' => ['sometimes', 'numeric', 'decimal:0,2', 'min:0'],
            'tax_rate' => ['sometimes', 'numeric', 'decimal:0,4', 'min:0', 'max:100'],
            'items' => ['sometimes', 'required', 'array', 'min:1'],
            'items.*.product_id' => ['required_with:items', 'integer', 'distinct', 'exists:products,id'],
            'items.*.quantity' => ['required_with:items', 'integer', 'min:1', 'max:1000000'],
        ];
    }
}

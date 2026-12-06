<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'sku' => ['prohibited'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['present', 'nullable', 'string'],
            'unit_price' => ['required', 'numeric', 'min:0'],
            'is_active' => ['required', 'boolean'],
            'stock_quantity' => ['required', 'integer', 'min:0'],
        ];
    }
}

<?php

namespace App\Http\Requests\Api;

use App\Services\SystemOptionsService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangeOrderStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(app(SystemOptionsService::class)->orderStatusValues())],
            'remarks' => ['nullable', 'string', 'max:2000'],
        ];
    }
}

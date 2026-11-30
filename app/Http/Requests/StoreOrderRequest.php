<?php

namespace App\Http\Requests;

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
        return [
            'customer_id' => ['required', Rule::exists('users', 'id')->where('role', 'customer')],
            'package_id' => ['required', Rule::exists('packages', 'id')->where('is_active', true)],
            'quantity' => ['required', 'numeric', 'min:0.1'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}

<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{6,30}$/'],
            'address' => ['nullable', 'string', 'max:500'],
            'country' => ['sometimes', 'nullable', 'string', 'in:' . implode(',', \App\Support\Money::codes())],
        ];
    }
}

<?php

namespace App\Http\Requests\Api\Auth;

use App\Enums\RoleName;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CardLoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'role' => ['required', 'string', Rule::in([RoleName::Student->value, RoleName::Teacher->value])],
            'card_number' => ['required', 'string', 'max:100'],
            'pin' => ['required', 'string', 'digits_between:4,12'],
            'device_name' => ['nullable', 'string', 'max:255'],
        ];
    }
}

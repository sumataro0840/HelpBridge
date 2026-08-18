<?php

namespace App\Http\Requests\Api;

use App\Models\User;
use App\Support\Locale;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'uid' => ['required', 'string', 'alpha_dash:ascii', 'min:3', 'max:40', 'unique:'.User::class],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'languages' => ['nullable', 'array'],
            'languages.*' => ['string', Rule::in(User::LANGUAGE_OPTIONS)],
            'bio' => ['nullable', 'string', 'max:3000'],
            'preferred_locale' => ['nullable', Rule::in(array_keys(Locale::OPTIONS))],
            'device_name' => ['nullable', 'string', 'max:100'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ];
    }
}

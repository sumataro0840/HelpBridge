<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Support\Locale;
use App\Support\Prefecture;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'uid' => [
                'required',
                'string',
                'alpha_dash:ascii',
                'min:3',
                'max:40',
                Rule::unique(User::class)->ignore($this->user()->id),
            ],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($this->user()->id),
            ],
            'languages' => ['nullable', 'array'],
            'languages.*' => ['string', Rule::in(User::LANGUAGE_OPTIONS)],
            'bio' => ['nullable', 'string', 'max:3000'],
            'preferred_locale' => ['required', 'string', Rule::in(array_keys(Locale::OPTIONS))],
            'residence_prefecture' => ['nullable', 'string', Rule::in(Prefecture::OPTIONS)],
            'social_links' => ['nullable', 'array'],
            'social_links.x' => ['nullable', 'url', 'max:255'],
            'social_links.instagram' => ['nullable', 'url', 'max:255'],
            'social_links.facebook' => ['nullable', 'url', 'max:255'],
            'social_links.linkedin' => ['nullable', 'url', 'max:255'],
        ];
    }
}

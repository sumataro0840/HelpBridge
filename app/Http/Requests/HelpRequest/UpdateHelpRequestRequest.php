<?php

namespace App\Http\Requests\HelpRequest;

use App\Models\HelpRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateHelpRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('help_request')) ?? false;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'location' => ['required', 'string', 'max:255'],
            'preferred_datetime' => ['required', 'date'],
            'reward' => ['required', 'integer', 'min:0', 'max:1000000'],
            'language' => ['required', 'string', 'max:100'],
            'status' => ['required', Rule::in([HelpRequest::STATUS_OPEN, HelpRequest::STATUS_CLOSED])],
        ];
    }
}

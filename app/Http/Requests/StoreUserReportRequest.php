<?php

namespace App\Http\Requests;

use App\Models\UserReport;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUserReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', Rule::in(UserReport::REASONS)],
            'details' => ['nullable', 'string', 'max:2000'],
        ];
    }
}

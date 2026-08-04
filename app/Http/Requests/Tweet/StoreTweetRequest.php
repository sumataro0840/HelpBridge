<?php

namespace App\Http\Requests\Tweet;

use App\Models\Tweet;
use Illuminate\Foundation\Http\FormRequest;

class StoreTweetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Tweet::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'body' => ['nullable', 'string', 'max:280', 'required_without:image'],
            'image' => ['nullable', 'image', 'max:5120'],
        ];
    }
}

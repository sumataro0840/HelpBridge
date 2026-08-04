<?php

namespace App\Http\Requests\Tweet;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTweetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('tweet')) ?? false;
    }

    public function rules(): array
    {
        return [
            'body' => ['nullable', 'string', 'max:280', 'required_without:image'],
            'image' => ['nullable', 'image', 'max:5120'],
        ];
    }
}

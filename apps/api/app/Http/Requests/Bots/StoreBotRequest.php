<?php

namespace App\Http\Requests\Bots;

use Illuminate\Foundation\Http\FormRequest;

class StoreBotRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'tone' => ['nullable', 'string', 'max:40'],
            'language' => ['nullable', 'string', 'max:12'],
            'welcome_message' => ['nullable', 'string', 'max:500'],
            'instructions' => ['nullable', 'string', 'max:4000'],
            'allowed_domains' => ['nullable', 'array'],
            'allowed_domains.*' => ['string', 'max:255'],
        ];
    }
}

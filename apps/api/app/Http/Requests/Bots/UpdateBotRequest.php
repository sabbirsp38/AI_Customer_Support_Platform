<?php

namespace App\Http\Requests\Bots;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBotRequest extends FormRequest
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
            'name' => ['sometimes', 'string', 'min:2', 'max:120'],
            'tone' => ['sometimes', 'string', 'max:40'],
            'language' => ['sometimes', 'string', 'max:12'],
            'welcome_message' => ['sometimes', 'string', 'max:500'],
            'instructions' => ['sometimes', 'nullable', 'string', 'max:4000'],
            'color' => ['sometimes', 'string', 'max:20'],
            'logo_url' => ['sometimes', 'nullable', 'url', 'max:500'],
            'position' => ['sometimes', Rule::in(['left', 'right'])],
            'allowed_domains' => ['sometimes', 'array'],
            'allowed_domains.*' => ['string', 'max:255'],
        ];
    }
}

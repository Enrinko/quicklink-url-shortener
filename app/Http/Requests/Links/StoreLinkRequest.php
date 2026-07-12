<?php

namespace App\Http\Requests\Links;

use Illuminate\Foundation\Http\FormRequest;

class StoreLinkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            // http/https only: never shorten javascript:, data: or ftp: URLs.
            'original_url' => ['required', 'string', 'max:2048', 'url:http,https'],
            'expires_at' => ['nullable', 'date', 'after:now'],
        ];
    }
}

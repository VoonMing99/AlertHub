<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreWebhookSourceRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return current_org() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'source_key' => 'required|string|max:255|unique:webhook_sources,source_key',
            'source_type' => 'required|string|in:github,stripe,monitoring,custom',
            'name' => 'required|string|max:255',
            'signing_secret' => 'nullable|string|max:255',
            'event_mappings' => 'nullable|array',
            'is_active' => 'required|boolean',
        ];
    }
}

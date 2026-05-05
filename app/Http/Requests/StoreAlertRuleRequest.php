<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreAlertRuleRequest extends FormRequest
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
            'name' => 'required|string|max:255',
            'source_type' => 'required|string|in:github,stripe,monitoring,custom',
            'event_type' => 'required|string',
            'conditions' => 'required|nullable|array',
            'action' => 'required|string|in:notify,escalate,digest',
            'priority' => 'required|string|in:low,medium,high,critical',
            'is_active' => 'boolean',
        ];
    }
}

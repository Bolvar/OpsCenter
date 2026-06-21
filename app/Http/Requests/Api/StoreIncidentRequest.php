<?php

namespace App\Http\Requests\Api;

use App\Enums\IncidentSeverity;
use App\Enums\IncidentType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreIncidentRequest extends FormRequest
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
            'environment' => ['required', 'string', 'max:100'],
            'type' => ['required', 'string', Rule::enum(IncidentType::class)],
            'category' => ['nullable', 'string', 'max:255'],
            'severity' => ['required', 'string', Rule::enum(IncidentSeverity::class)],
            'module' => ['nullable', 'string', 'max:255'],
            'operation' => ['nullable', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:10000'],
            'exception_class' => ['nullable', 'string', 'max:255'],
            'file' => ['nullable', 'string', 'max:500'],
            'line' => ['nullable', 'integer', 'min:1'],
            'stack_trace' => ['nullable', 'string'],
            'context' => ['nullable', 'array'],
            'request_id' => ['nullable', 'string', 'max:255'],
            'correlation_id' => ['nullable', 'string', 'max:255'],
            'commit_hash' => ['nullable', 'string', 'max:64'],
            'occurred_at' => ['required', 'date'],
        ];
    }
}

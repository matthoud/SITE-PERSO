<?php

namespace App\Http\Requests\Admin;

use App\Enums\ServiceStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ServiceIncidentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in([ServiceStatus::Degraded->value, ServiceStatus::Down->value, ServiceStatus::Maintenance->value])],
            'title' => ['required', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:5000'],
            'started_at' => ['nullable', 'date'],
            'ended_at' => ['nullable', 'date', Rule::when($this->filled('started_at'), 'after_or_equal:started_at')],
            'is_public' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'status' => 'type',
            'title' => 'titre',
            'note' => 'explication',
            'started_at' => 'début',
            'ended_at' => 'fin',
            'is_public' => 'visibilité',
        ];
    }
}

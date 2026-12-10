<?php

namespace App\Http\Requests\Admin;

use App\Enums\CategoryScope;
use App\Enums\MonitoringType;
use App\Enums\ServiceStatus;
use App\Models\Service;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ServiceRequest extends FormRequest
{
    /**
     * L'accès est déjà vérifié par les middlewares auth et admin.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $service = $this->route('service');

        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'nullable', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('services', 'slug')->ignore($service instanceof Service ? $service->id : null),
            ],
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')->where('scope', CategoryScope::Service->value)],
            'description' => ['nullable', 'string', 'max:2000'],
            'public_url' => ['nullable', 'url:http,https', 'max:255'],
            'is_public' => ['boolean'],
            'position' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'monitoring' => ['required', Rule::enum(MonitoringType::class)],
            // Adresse sondée par le serveur : jamais envoyée aux visiteurs.
            'check_url' => ['nullable', 'required_if:monitoring,http', 'url:http,https', 'max:255'],
            'kuma_monitor_id' => ['nullable', 'required_if:monitoring,uptime_kuma', 'integer', 'min:1'],
            'manual_status' => ['nullable', Rule::enum(ServiceStatus::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nom',
            'slug' => 'adresse',
            'category_id' => 'catégorie',
            'description' => 'description',
            'public_url' => 'adresse publique',
            'is_public' => 'visibilité',
            'position' => 'position',
            'monitoring' => 'surveillance',
            'check_url' => 'adresse à vérifier',
            'kuma_monitor_id' => 'identifiant de la sonde Uptime Kuma',
            'manual_status' => 'statut manuel',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'slug.regex' => "L'adresse ne peut contenir que des lettres minuscules sans accent, des chiffres et des tirets.",
            'check_url.required_if' => "L'adresse à vérifier est obligatoire pour une vérification HTTP.",
            'kuma_monitor_id.required_if' => "L'identifiant de la sonde est obligatoire pour une surveillance Uptime Kuma.",
        ];
    }
}

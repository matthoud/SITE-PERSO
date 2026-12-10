<?php

namespace App\Http\Requests\Admin;

use App\Enums\CategoryScope;
use App\Enums\ProjectState;
use App\Enums\PublicationStatus;
use App\Models\Project;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProjectRequest extends FormRequest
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
        $project = $this->route('project');

        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'nullable', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('projects', 'slug')->ignore($project instanceof Project ? $project->id : null),
            ],
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')->where('scope', CategoryScope::Project->value)],
            'summary' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:200000'],
            'objectives' => ['nullable', 'string', 'max:20000'],
            'state' => ['required', Rule::enum(ProjectState::class)],
            'started_at' => ['nullable', 'date'],
            'last_update_at' => ['nullable', 'date'],
            'repository_url' => ['nullable', 'url:http,https', 'max:255'],
            'demo_url' => ['nullable', 'url:http,https', 'max:255'],
            'github_repository_id' => ['nullable', 'integer', Rule::exists('github_repositories', 'id')],
            'is_featured' => ['boolean'],
            'status' => ['required', Rule::enum(PublicationStatus::class)],
            'published_at' => ['nullable', 'date'],
            'position' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'technologies' => ['array', 'max:30'],
            'technologies.*' => ['string', 'max:60', 'distinct:ignore_case'],
            'documentation_ids' => ['array', 'max:50'],
            'documentation_ids.*' => ['integer', 'distinct', Rule::exists('documentations', 'id')->whereNull('deleted_at')],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string', 'max:320'],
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
            'summary' => 'résumé',
            'description' => 'description',
            'objectives' => 'objectifs',
            'state' => 'état',
            'started_at' => 'date de début',
            'last_update_at' => 'date de dernière mise à jour',
            'repository_url' => 'lien du code source',
            'demo_url' => 'lien de démonstration',
            'github_repository_id' => 'dépôt GitHub',
            'is_featured' => 'mise en avant',
            'status' => 'statut',
            'published_at' => 'date de publication',
            'position' => 'position',
            'technologies' => 'technologies',
            'technologies.*' => 'technologie',
            'documentation_ids' => 'documentations liées',
            'documentation_ids.*' => 'documentation liée',
            'seo_title' => 'titre pour les moteurs de recherche',
            'seo_description' => 'description pour les moteurs de recherche',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'slug.regex' => "L'adresse ne peut contenir que des lettres minuscules sans accent, des chiffres et des tirets.",
        ];
    }
}

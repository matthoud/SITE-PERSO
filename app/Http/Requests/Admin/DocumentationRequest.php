<?php

namespace App\Http\Requests\Admin;

use App\Enums\CategoryScope;
use App\Enums\PublicationStatus;
use App\Enums\Visibility;
use App\Models\Documentation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DocumentationRequest extends FormRequest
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
        $doc = $this->route('documentation');

        return [
            'title' => ['required', 'string', 'max:255'],
            'slug' => [
                'nullable', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('documentations', 'slug')->ignore($doc instanceof Documentation ? $doc->id : null),
            ],
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')->where('scope', CategoryScope::Documentation->value)],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'body_md' => ['nullable', 'string', 'max:200000'],
            'visibility' => ['required', Rule::enum(Visibility::class)],
            'status' => ['required', Rule::enum(PublicationStatus::class)],
            'published_at' => ['nullable', 'date'],
            'tags' => ['array', 'max:20'],
            'tags.*' => ['string', 'max:50', 'distinct:ignore_case'],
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
            'title' => 'titre',
            'slug' => 'adresse',
            'category_id' => 'catégorie',
            'excerpt' => 'résumé',
            'body_md' => 'contenu',
            'visibility' => 'visibilité',
            'status' => 'statut',
            'published_at' => 'date de publication',
            'tags' => 'mots-clés',
            'tags.*' => 'mot-clé',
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

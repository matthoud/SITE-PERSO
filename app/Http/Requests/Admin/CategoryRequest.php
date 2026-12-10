<?php

namespace App\Http\Requests\Admin;

use App\Models\Category;
use App\Support\CategoryOptions;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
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
        $scope = (string) $this->route('scope');
        $category = $this->route('category');
        $forbidden = $category instanceof Category ? CategoryOptions::descendantsAndSelf($category) : [];

        return [
            'name' => ['required', 'string', 'max:100'],
            'slug' => [
                'nullable', 'string', 'max:100', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('categories', 'slug')->where('scope', $scope)->ignore($category instanceof Category ? $category->id : null),
            ],
            'parent_id' => ['nullable', 'integer', Rule::exists('categories', 'id')->where('scope', $scope), Rule::notIn($forbidden)],
            'description' => ['nullable', 'string', 'max:500'],
            'position' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['name' => 'nom', 'slug' => 'adresse', 'parent_id' => 'catégorie parente', 'position' => 'position'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'slug.regex' => "L'adresse ne peut contenir que des lettres minuscules sans accent, des chiffres et des tirets.",
            'parent_id.not_in' => 'Une catégorie ne peut pas être rangée dans elle-même ni dans une de ses sous-catégories.',
        ];
    }
}

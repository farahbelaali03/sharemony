<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategorieRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // le middleware role:admin protège déjà les routes
    }

    public function rules(): array
    {
        // en modification, on ignore la catégorie elle-même pour la règle unique
        $categorie = $this->route('categorie');

        return [
            'nom' => [
                'required', 'string', 'max:80',
                Rule::unique('categorie', 'nom')->ignore($categorie?->id),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'nom.required' => 'Le nom de la catégorie est obligatoire.',
            'nom.max' => 'Le nom ne doit pas dépasser 80 caractères.',
            'nom.unique' => 'Cette catégorie existe déjà.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['nom' => trim((string) $this->nom)]);
    }
}

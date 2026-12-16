<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

// Nouvelle alerte (EF-19) : une famille, une ville, ou les deux.
class AbonnementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // le middleware role:membre protège déjà les routes
    }

    public function rules(): array
    {
        return [
            'id_categorie' => ['nullable', 'required_without:ville', 'integer', 'exists:categorie,id'],
            'ville' => ['nullable', 'required_without:id_categorie', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'id_categorie.required_without' => 'Choisissez une famille, une ville, ou les deux.',
            'id_categorie.exists' => 'Cette famille n\'existe pas.',
            'ville.required_without' => 'Choisissez une famille, une ville, ou les deux.',
            'ville.max' => 'Le nom de la ville ne doit pas dépasser 100 caractères.',
        ];
    }

    // « Toutes » arrive vide ; la ville est nettoyée (espaces, première lettre en majuscule).
    protected function prepareForValidation(): void
    {
        $ville = preg_replace('/\s+/u', ' ', trim((string) $this->ville));

        $this->merge([
            'id_categorie' => $this->id_categorie ?: null,
            'ville' => $ville === '' ? null : mb_strtoupper(mb_substr($ville, 0, 1)).mb_substr($ville, 1),
        ]);
    }
}

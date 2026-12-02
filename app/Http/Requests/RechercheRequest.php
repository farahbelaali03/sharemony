<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RechercheRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // la recherche est publique (RG-01)
    }

    /**
     * Règles de validation (RG-04 : début non passé, fin après le début).
     */
    public function rules(): array
    {
        return [
            'ville' => ['nullable', 'string', 'max:100'],
            'debut' => ['nullable', 'date', 'after_or_equal:today', 'required_with:fin'],
            'fin' => ['nullable', 'date', 'after_or_equal:debut', 'required_with:debut'],
            'categorie' => ['nullable', 'integer', 'exists:categorie,id'],
            'prixMin' => ['nullable', 'numeric', 'min:0'],
            'prixMax' => ['nullable', 'numeric', 'min:0'],
            'notePartenaireMin' => ['nullable', 'numeric', 'between:1,5'],
            'noteObjetMin' => ['nullable', 'numeric', 'between:1,5'],
            'livraison' => ['nullable', 'boolean'],
            'tri' => ['nullable', 'in:prix_asc,prix_desc,note'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'debut.after_or_equal' => 'La date de début ne peut pas être passée.',
            'debut.required_with' => 'Indiquez la date de début.',
            'fin.after_or_equal' => 'La date de fin doit être le jour du début ou après.',
            'fin.required_with' => 'Indiquez la date de fin.',
        ];
    }
}

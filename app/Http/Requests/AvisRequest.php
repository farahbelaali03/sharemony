<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

// EF-22 : le client note l'état de l'objet et la sympathie du partenaire, le partenaire note la sympathie du client.
class AvisRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // vérifié par AvisPolicy dans le contrôleur
    }

    private function estClient(): bool
    {
        return (int) $this->route('reservation')?->id_client === (int) $this->user()?->id;
    }

    public function rules(): array
    {
        return [
            'note_etat' => $this->estClient()
                ? ['required', 'integer', 'between:1,5']
                : ['prohibited'],
            'note_sympathie' => ['required', 'integer', 'between:1,5'],
            'commentaire' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'note_etat.required' => 'Choisissez une note pour l’état de l’objet.',
            'note_etat.between' => 'La note va de 1 à 5 étoiles.',
            'note_sympathie.required' => 'Choisissez une note de sympathie.',
            'note_sympathie.between' => 'La note va de 1 à 5 étoiles.',
            'commentaire.max' => 'Le commentaire ne doit pas dépasser 1000 caractères.',
        ];
    }
}

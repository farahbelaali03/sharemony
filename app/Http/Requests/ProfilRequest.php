<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProfilRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'surnom' => ['required', 'string', 'max:50'],
            'nom' => ['nullable', 'string', 'max:100'],
            'prenom' => ['required', 'string', 'max:100'],
            'telephone' => ['nullable', 'string', 'max:20'],
            'adresse' => ['nullable', 'string', 'max:255'],
            'ville' => ['nullable', 'string', 'max:100'],
            // changement de mot de passe : facultatif, mais l'ancien doit être juste
            'mot_de_passe_actuel' => ['required_with:nouveau_mot_de_passe', 'nullable', 'current_password'],
            'nouveau_mot_de_passe' => ['nullable', 'string', 'min:8', 'confirmed'],
        ];
    }
}

<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class InscriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'surnom' => ['required', 'string', 'max:50'],
            'email' => ['required', 'email', 'max:255', 'unique:utilisateur,email'],
            'mot_de_passe' => ['required', 'string', 'min:8', 'confirmed'],
            'nom' => ['nullable', 'string', 'max:100'],
            'prenom' => ['required', 'string', 'max:50'],
            'telephone' => ['nullable', 'string', 'max:20'],
            'adresse' => ['nullable', 'string', 'max:255'],
            'ville' => ['nullable', 'string', 'max:100'],
        ];
    }
}
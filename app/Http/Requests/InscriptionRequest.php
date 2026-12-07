<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class InscriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    // EF-01 : tous les champs sont obligatoires (les coordonnées servent après la confirmation, RG-06)
    public function rules(): array
    {
        return [
            'surnom' => ['required', 'string', 'max:50', 'unique:utilisateur,surnom'],
            'email' => ['required', 'email', 'max:255', 'unique:utilisateur,email'],
            'mot_de_passe' => ['required', 'string', 'min:8', 'confirmed'],
            'nom' => ['required', 'string', 'max:100'],
            'prenom' => ['required', 'string', 'max:100'],
            // numéro marocain : 06 12 34 56 78 ou +212 6 12 34 56 78
            'telephone' => ['required', 'string', 'regex:/^(\+212|0)[5-7]\d{8}$/'],
            'adresse' => ['required', 'string', 'max:255'],
            'ville' => ['required', 'string', 'max:100'],
        ];
    }

    // on enlève les espaces du téléphone avant la validation
    protected function prepareForValidation(): void
    {
        if ($this->telephone) {
            $this->merge(['telephone' => str_replace([' ', '.', '-'], '', $this->telephone)]);
        }
    }

    public function messages(): array
    {
        return [
            'surnom.unique' => 'Ce surnom est déjà pris.',
            'email.unique' => 'Un compte existe déjà avec cette adresse email.',
            'telephone.regex' => 'Le numéro de téléphone doit ressembler à 0612345678.',
            'mot_de_passe.confirmed' => 'Les deux mots de passe ne sont pas identiques.',
        ];
    }
}

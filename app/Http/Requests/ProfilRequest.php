<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfilRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    // EF-05 : mise à jour des informations du profil (l'email ne change pas)
    public function rules(): array
    {
        $id = $this->user()?->id;

        return [
            'surnom' => ['required', 'string', 'max:50', Rule::unique('utilisateur', 'surnom')->ignore($id)],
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
            'telephone.regex' => 'Le numéro de téléphone doit ressembler à 0612345678.',
        ];
    }
}
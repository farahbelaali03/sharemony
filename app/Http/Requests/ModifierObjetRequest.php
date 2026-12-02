<?php

namespace App\Http\Requests;

// mêmes règles que l'ajout, avec deux différences pour la modification
class ModifierObjetRequest extends AjouterObjetRequest
{
    // seul le propriétaire de l'annonce peut la modifier
    public function authorize(): bool
    {
        return $this->user() !== null && $this->route('objet')->id_partenaire == $this->user()->id;
    }

    public function rules(): array
    {
        $regles = parent::rules();

        // les photos sont facultatives : sans nouvelle photo, on garde les anciennes
        $regles['photos'] = ['nullable', 'array', 'max:5'];

        // la date de début peut déjà être passée pour une annonce en ligne
        $regles['date_debut_dispo'] = ['required', 'date'];

        return $regles;
    }
}

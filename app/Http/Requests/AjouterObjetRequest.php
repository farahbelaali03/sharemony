<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AjouterObjetRequest extends FormRequest
{
    // tout membre connecté peut publier une annonce (la route vérifie déjà role:membre)
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->estMembre();
    }

    public function rules(): array
    {
        return [
            'titre' => ['required', 'string', 'max:150'],
            'id_categorie' => ['required', 'exists:categorie,id'],
            'marque' => ['nullable', 'string', 'max:100'],
            'etat' => ['required', 'in:neuf,tres_bon,bon,use'],
            'prix_jour' => ['required', 'numeric', 'gt:0', 'max:99999'],
            'caution' => ['required', 'numeric', 'min:0', 'max:99999'],
            'description' => ['required', 'string', 'max:3000'],
            // RG-02 : 1 à 5 photos, jpg / png / webp, 2 Mo max chacune
            'photos' => ['required', 'array', 'min:1', 'max:5'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'date_debut_dispo' => ['required', 'date', 'after_or_equal:today'],
            'date_fin_dispo' => ['required', 'date', 'after_or_equal:date_debut_dispo'],
            'ville' => ['required', 'string', 'max:100'],
            'quartier' => ['nullable', 'string', 'max:100'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'livraison_possible' => ['nullable', 'boolean'],
            'frais_livraison' => ['nullable', 'numeric', 'min:0', 'max:9999'],
        ];
    }

    // messages d'erreur en français
    public function messages(): array
    {
        return [
            'required' => 'Le champ :attribute est obligatoire.',
            'string' => 'Le champ :attribute doit être un texte.',
            'numeric' => 'Le champ :attribute doit être un nombre.',
            'date' => 'Le champ :attribute doit être une date valide.',
            'boolean' => 'Le champ :attribute est invalide.',
            'exists' => 'Le champ :attribute est invalide.',
            'in' => 'Le champ :attribute est invalide.',
            'max.string' => 'Le champ :attribute ne doit pas dépasser :max caractères.',
            'max.numeric' => 'Le champ :attribute ne doit pas dépasser :max.',
            'min.numeric' => 'Le champ :attribute doit être au moins :min.',
            'between.numeric' => 'Le champ :attribute doit être entre :min et :max.',
            'id_categorie.required' => 'Choisissez une famille.',
            'prix_jour.gt' => 'Le prix par jour doit être supérieur à 0.',
            'date_debut_dispo.after_or_equal' => 'La date de début ne peut pas être dans le passé.',
            'date_fin_dispo.after_or_equal' => 'La date de fin doit être après la date de début.',
            'photos.required' => 'Ajoutez au moins une photo.',
            'photos.array' => 'Les photos sont invalides.',
            'photos.min' => 'Ajoutez au moins une photo.',
            'photos.max' => 'Vous pouvez ajouter 5 photos au maximum.',
            'photos.*.image' => 'Une des photos n\'est pas une image.',
            'photos.*.mimes' => 'Photo refusée : format non autorisé (jpg, png ou webp).',
            'photos.*.max' => 'Photo refusée : 2 Mo au maximum.',
        ];
    }

    // noms des champs affichés dans les messages
    public function attributes(): array
    {
        return [
            'titre' => 'titre',
            'id_categorie' => 'famille',
            'marque' => 'marque',
            'etat' => 'état',
            'prix_jour' => 'prix par jour',
            'caution' => 'caution',
            'description' => 'description',
            'date_debut_dispo' => 'date de début',
            'date_fin_dispo' => 'date de fin',
            'ville' => 'ville',
            'quartier' => 'quartier',
            'frais_livraison' => 'frais de livraison',
        ];
    }
}

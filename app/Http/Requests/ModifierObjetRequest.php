<?php

namespace App\Http\Requests;

// mêmes règles que l'ajout, avec deux différences pour la modification
class ModifierObjetRequest extends AjouterObjetRequest
{
    // seul le propriétaire de l'annonce peut la modifier
    public function authorize(): bool
    {
        // seulement le propriétaire, et pas si l'annonce est retirée par l'administration
        return $this->user() !== null && $this->route('objet')->id_partenaire == $this->user()->id
            && $this->route('objet')->statut !== 'retiree';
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

    // la nouvelle période doit contenir les réservations en attente ou confirmées (RG-03)
    public function withValidator($validateur): void
    {
        $validateur->after(function ($v) {
            if ($v->errors()->isNotEmpty()) {
                return;
            }

            $reservation = $this->route('objet')->reservations()
                ->whereIn('statut', ['en_attente', 'confirmee'])
                ->where(function ($q) {
                    $q->whereDate('date_debut', '<', $this->date_debut_dispo)
                        ->orWhereDate('date_fin', '>', $this->date_fin_dispo);
                })
                ->orderBy('date_debut')
                ->first();

            if ($reservation) {
                $v->errors()->add('date_fin_dispo', 'Une réservation existe du '.$reservation->date_debut->format('d/m/Y')
                    .' au '.$reservation->date_fin->format('d/m/Y').' : la période de disponibilité doit la contenir.');
            }
        });
    }
}

<?php

namespace App\Http\Requests;

// mêmes règles que l'ajout, avec deux différences pour la modification
class ModifierObjetRequest extends AjouterObjetRequest
{
    // seulement le propriétaire, et pas si l'annonce est retirée par l'administration
    public function authorize(): bool
    {
        $objet = $this->route('objet');

        return $this->user() !== null && $objet->id_partenaire == $this->user()->id
            && $objet->statut !== 'retiree';
    }

    public function rules(): array
    {
        $regles = parent::rules();

        // les photos sont facultatives : les nouvelles s'ajoutent aux anciennes
        $regles['photos'] = ['nullable', 'array', 'max:5'];
        // numéros des anciennes photos retirées avec le bouton ×
        $regles['photos_supprimees'] = ['nullable', 'array'];
        $regles['photos_supprimees.*'] = ['integer'];

        // la date de début peut déjà être passée pour une annonce en ligne
        $regles['date_debut_dispo'] = ['required', 'date'];

        return $regles;
    }

    public function withValidator($validateur): void
    {
        // RG-02 : après la modification, l'annonce garde entre 1 et 5 photos
        $validateur->after(function ($v) {
            if ($v->errors()->isNotEmpty()) {
                return;
            }

            $objet = $this->route('objet');
            $retirees = $objet->photos()->whereIn('id', $this->input('photos_supprimees', []))->count();
            $total = $objet->photos()->count() - $retirees + count($this->file('photos', []));

            // (on vérifie le minimum seulement si des photos ont été retirées)
            if ($total < 1 && $retirees > 0) {
                $v->errors()->add('photos', 'Gardez ou ajoutez au moins une photo.');
            } elseif ($total > 5) {
                $v->errors()->add('photos', 'Vous pouvez avoir 5 photos au maximum.');
            }
        });

        // la nouvelle période doit contenir les réservations en attente ou confirmées (RG-03)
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

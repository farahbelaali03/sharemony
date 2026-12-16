<?php

namespace Tests\Unit;

use App\Models\Abonnement;
use App\Models\Objet;
use Tests\TestCase;

// Tests unitaires : la comparaison d'une alerte avec une annonce, sans base de données (EF-23, RG-15).
class AbonnementTest extends TestCase
{
    private function alerte(?int $famille, ?string $ville): Abonnement
    {
        return (new Abonnement)->forceFill(['id_categorie' => $famille, 'ville' => $ville]);
    }

    private function annonce(int $famille, string $ville): Objet
    {
        return (new Objet)->forceFill(['id_categorie' => $famille, 'ville' => $ville]);
    }

    public function test_la_ville_est_comparee_sans_majuscules_espaces_ni_accents(): void
    {
        $this->assertSame('tetouan', Abonnement::normaliser('  Tétouan '));
        $this->assertSame(Abonnement::normaliser('TETOUAN'), Abonnement::normaliser('tétouan'));
        $this->assertSame('al hoceima', Abonnement::normaliser('Al Hoceïma'));
        $this->assertSame('', Abonnement::normaliser(null));
    }

    public function test_une_alerte_famille_et_ville_concerne_seulement_cette_famille_dans_cette_ville(): void
    {
        $alerte = $this->alerte(1, 'Tetouan');

        $this->assertTrue($alerte->concerne($this->annonce(1, 'Tétouan')));
        $this->assertFalse($alerte->concerne($this->annonce(2, 'Tétouan')));
        $this->assertFalse($alerte->concerne($this->annonce(1, 'Martil')));
    }

    public function test_un_champ_vide_veut_dire_toutes_les_familles_ou_toutes_les_villes(): void
    {
        $this->assertTrue($this->alerte(null, 'Tétouan')->concerne($this->annonce(7, 'tétouan')));
        $this->assertTrue($this->alerte(1, null)->concerne($this->annonce(1, 'Rabat')));
    }
}

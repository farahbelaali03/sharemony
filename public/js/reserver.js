// Page « Réserver » : total indicatif et adresse de livraison affichée seulement si besoin
const formReserver = document.getElementById('form-reserver');
const champDebut = document.getElementById('debut');
const champFin = document.getElementById('fin');
const caseLivraison = document.getElementById('livraison');
const blocAdresse = document.getElementById('bloc-adresse');
const zoneTotal = document.getElementById('total-reservation');

const prixJour = parseFloat(formReserver.dataset.prix);
const fraisLivraison = parseFloat(formReserver.dataset.frais) || 0;

function mettreAJour() {
    // adresse visible seulement si la livraison est cochée
    if (blocAdresse) {
        blocAdresse.style.display = (caseLivraison && caseLivraison.checked) ? '' : 'none';
    }

    // la date de fin ne peut pas être avant la date de début
    if (champDebut.value) {
        champFin.min = champDebut.value;
    }

    zoneTotal.textContent = '';
    if (!champDebut.value || !champFin.value || champFin.value < champDebut.value) {
        return;
    }

    // RG-04 : date de début et date de fin incluses
    const unJour = 24 * 60 * 60 * 1000;
    const jours = Math.round((new Date(champFin.value) - new Date(champDebut.value)) / unJour) + 1;
    let total = jours * prixJour;
    if (caseLivraison && caseLivraison.checked) {
        total += fraisLivraison;
    }

    zoneTotal.textContent = jours + (jours > 1 ? ' jours' : ' jour') + ' : ' + total.toLocaleString('fr-FR') + ' DH au total';
}

[champDebut, champFin, caseLivraison].forEach(function (champ) {
    if (champ) {
        champ.addEventListener('change', mettreAJour);
    }
});
mettreAJour();

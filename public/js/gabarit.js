// Gabarit commun : ouverture et fermeture du menu sur téléphone.
document.addEventListener('DOMContentLoaded', function () {
    var bouton = document.getElementById('menu-bouton');
    var menu = document.getElementById('menu-principal');

    if (!bouton || !menu) {
        return;
    }

    function fermerMenu() {
        menu.classList.remove('ouvert');
        bouton.setAttribute('aria-expanded', 'false');
    }

    bouton.addEventListener('click', function () {
        var ouvert = menu.classList.toggle('ouvert');
        bouton.setAttribute('aria-expanded', ouvert ? 'true' : 'false');
    });

    // Fermer le menu mobile si l'utilisateur clique en dehors ou appuie sur Échap.
    document.addEventListener('click', function (evenement) {
        if (menu.classList.contains('ouvert') && !menu.contains(evenement.target) && !bouton.contains(evenement.target)) {
            fermerMenu();
        }
    });

    document.addEventListener('keydown', function (evenement) {
        if (evenement.key === 'Escape' && menu.classList.contains('ouvert')) {
            fermerMenu();
            bouton.focus();
        }
    });
});
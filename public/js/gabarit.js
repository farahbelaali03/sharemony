// Gabarit commun : ouverture et fermeture du menu sur téléphone.
document.addEventListener('DOMContentLoaded', function () {
    var bouton = document.getElementById('menu-bouton');
    var menu = document.getElementById('menu-principal');

    if (!bouton || !menu) {
        return;
    }

    bouton.addEventListener('click', function () {
        var ouvert = menu.classList.toggle('ouvert');
        bouton.setAttribute('aria-expanded', ouvert ? 'true' : 'false');
    });
});

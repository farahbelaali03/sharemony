// Page Alertes : la liste des villes fonctionne comme sur « Publier ».
// « Autre… » fait apparaître un champ pour taper une ville ; sinon le champ reste caché
// et reçoit la ville choisie dans la liste (vide = toutes les villes).
document.addEventListener('DOMContentLoaded', function () {
    var liste = document.getElementById('choix-ville');
    var champ = document.getElementById('ville');
    if (!liste || !champ) {
        return;
    }

    liste.addEventListener('change', function () {
        if (liste.value === '__autre__') {
            champ.style.display = '';
            champ.value = '';
            champ.focus();
        } else {
            champ.style.display = 'none';
            champ.value = liste.value;
        }
    });
});

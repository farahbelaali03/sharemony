// Le texte du bouton suit la durée choisie : « Activer le premium pour 15 jours »
const bouton = document.getElementById('bouton-activer');

function majBouton() {
    const coche = document.querySelector('input[name="duree"]:checked');
    if (coche) {
        bouton.textContent = 'Activer le premium pour ' + coche.value + ' jours';
    }
}

document.querySelectorAll('input[name="duree"]').forEach(function (radio) {
    radio.addEventListener('change', majBouton);
});

majBouton();

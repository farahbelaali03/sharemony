// Gabarit commun : menu téléphone, menu espace membre, toasts et apparition au défilement.
document.addEventListener('DOMContentLoaded', function () {
    // 1. Menu mobile animé
    var bouton = document.getElementById('menu-bouton');
    var menu = document.getElementById('menu-principal');

    if (bouton && menu) {
        function fermerMenu() {
            menu.classList.remove('ouvert');
            bouton.setAttribute('aria-expanded', 'false');
            bouton.setAttribute('aria-label', 'Ouvrir le menu');
        }

        bouton.addEventListener('click', function () {
            var ouvert = menu.classList.toggle('ouvert');
            bouton.setAttribute('aria-expanded', ouvert ? 'true' : 'false');
            bouton.setAttribute('aria-label', ouvert ? 'Fermer le menu' : 'Ouvrir le menu');
        });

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
    }

    // 1 bis. Menu déroulant « Mon espace » (membre connecté)
    var menuEspace = document.getElementById('menu-espace');
    var boutonEspace = document.getElementById('bouton-espace');

    if (menuEspace && boutonEspace) {
        function fermerEspace() {
            menuEspace.classList.remove('ouvert');
            boutonEspace.setAttribute('aria-expanded', 'false');
        }

        boutonEspace.addEventListener('click', function (evenement) {
            evenement.stopPropagation();
            var ouvert = menuEspace.classList.toggle('ouvert');
            boutonEspace.setAttribute('aria-expanded', ouvert ? 'true' : 'false');
        });

        document.addEventListener('click', function (evenement) {
            if (menuEspace.classList.contains('ouvert') && !menuEspace.contains(evenement.target)) {
                fermerEspace();
            }
        });

        document.addEventListener('keydown', function (evenement) {
            if (evenement.key === 'Escape' && menuEspace.classList.contains('ouvert')) {
                fermerEspace();
                boutonEspace.focus();
            }
        });
    }

    // 2. Disparition automatique des toasts après 4 secondes
    var toasts = document.querySelectorAll('#zone-toasts .alerte');
    toasts.forEach(function (toast) {
        setTimeout(function () {
            toast.classList.add('toast-sortie');
            setTimeout(function () { toast.remove(); }, 350);
        }, 4000);
    });

    // 3. Apparition douce des éléments .apparait au défilement
    var elements = document.querySelectorAll('.apparait');
    if (elements.length) {
        if ('IntersectionObserver' in window) {
            var observateur = new IntersectionObserver(function (entrees) {
                entrees.forEach(function (entree) {
                    if (entree.isIntersecting) {
                        entree.target.classList.add('visible');
                        observateur.unobserve(entree.target);
                    }
                });
            }, { threshold: 0.12 });

            elements.forEach(function (el) { observateur.observe(el); });
        } else {
            elements.forEach(function (el) { el.classList.add('visible'); });
        }
    }
});
// Cloche des notifications : on redemande au serveur le nombre de non lues toutes les 20 secondes (AJAX),
// sans recharger la page. Même méthode que la recherche : XMLHttpRequest -> GET /Notifications/nonLues -> JSON.
document.addEventListener('DOMContentLoaded', function () {
    var cloche = document.getElementById('cloche-notifs');
    if (!cloche) {
        return;
    }

    // Seulement sur la page Notifications : id de la notification la plus récente affichée.
    var liste = document.getElementById('liste-notifs');
    var dernierId = liste ? parseInt(liste.dataset.dernierId, 10) : null;

    function afficherNombre(nb) {
        var pastille = cloche.querySelector('.pastille');

        if (nb === 0) {
            if (pastille) {
                pastille.remove();
            }
            cloche.setAttribute('aria-label', 'Notifications');
            return;
        }

        if (!pastille) {
            pastille = document.createElement('span');
            pastille.className = 'pastille';
            pastille.setAttribute('aria-hidden', 'true');
            cloche.appendChild(pastille);
        }
        pastille.textContent = nb > 9 ? '9+' : nb;
        cloche.setAttribute('aria-label', 'Notifications, ' + nb + ' non lue' + (nb > 1 ? 's' : ''));
    }

    function verifier() {
        // Onglet caché : on n'appelle pas le serveur pour rien.
        if (document.hidden) {
            return;
        }

        var requete = new XMLHttpRequest();
        requete.open('GET', cloche.dataset.urlNonLues);
        requete.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        requete.setRequestHeader('Accept', 'application/json');

        requete.onload = function () {
            if (requete.status !== 200) {
                return; // session expirée ou erreur : on garde l'affichage actuel
            }
            var reponse = JSON.parse(requete.responseText);
            afficherNombre(reponse.nbNonLues);

            // Nouvelle notification pendant qu'on est sur la page Notifications : on recharge la liste.
            if (liste && reponse.dernierId !== dernierId) {
                window.location.reload();
            }
        };
        requete.send();
    }

    setInterval(verifier, 20000);

    // Quand on revient sur l'onglet, on vérifie tout de suite.
    document.addEventListener('visibilitychange', verifier);
});

// Messagerie : la conversation s'ouvre sur le dernier message, puis on demande au serveur
// les nouveaux messages toutes les 5 secondes (AJAX, même méthode que la cloche, qui reste à 20 s).
document.addEventListener('DOMContentLoaded', function () {
    var fil = document.getElementById('fil-messages');
    if (!fil) {
        return;
    }
    fil.scrollTop = fil.scrollHeight;

    var dernierId = parseInt(fil.dataset.dernierId, 10) || 0;
    var dernierJour = fil.dataset.dernierJour || '';

    // Bulle d'un message : le texte est inséré avec textContent, jamais comme du HTML.
    function ajouterBulle(message) {
        var vide = fil.querySelector('.vide');
        if (vide) {
            vide.remove();
        }

        if (message.jour !== dernierJour) {
            var jour = document.createElement('p');
            jour.className = 'jour muet petit';
            jour.textContent = 'Aujourd’hui';
            fil.appendChild(jour);
            dernierJour = message.jour;
        }

        var bulle = document.createElement('div');
        bulle.className = 'bulle ' + (message.deMoi ? 'moi' : 'autre');
        message.contenu.split('\n').forEach(function (ligne, i) {
            if (i > 0) {
                bulle.appendChild(document.createElement('br'));
            }
            bulle.appendChild(document.createTextNode(ligne));
        });

        var heure = document.createElement('span');
        heure.className = 'heure';
        heure.textContent = message.heure;
        bulle.appendChild(heure);

        fil.appendChild(bulle);
    }

    function verifier() {
        // Onglet caché : on n'appelle pas le serveur pour rien.
        if (document.hidden) {
            return;
        }

        var requete = new XMLHttpRequest();
        requete.open('GET', fil.dataset.urlNouveaux + '?apres=' + dernierId);
        requete.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        requete.setRequestHeader('Accept', 'application/json');

        requete.onload = function () {
            if (requete.status !== 200) {
                return; // session expirée ou erreur : on garde l'affichage actuel
            }
            var messages = JSON.parse(requete.responseText).messages;
            if (messages.length === 0) {
                return;
            }
            messages.forEach(function (message) {
                ajouterBulle(message);
                dernierId = message.id;
            });
            fil.scrollTop = fil.scrollHeight;
        };
        requete.send();
    }

    setInterval(verifier, 5000); // conversation ouverte : on attend une réponse, donc 5 s

    // Quand on revient sur l'onglet, on vérifie tout de suite.
    document.addEventListener('visibilitychange', verifier);
});

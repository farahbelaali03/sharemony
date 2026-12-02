// Carte Leaflet (tuiles OpenStreetMap) : résultats de recherche et position sur la fiche (EF-15).
// Les textes des fenêtres sont créés avec textContent (S-03). Aucune coordonnée personnelle (RG-06).
(function () {
    'use strict';

    if (typeof L === 'undefined') {
        return;
    }

    var TUILES = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
    var ATTRIBUTION = '&copy; contributeurs <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>';
    var TETOUAN = [35.5785, -5.3684];

    function nouvelleCarte(conteneur, centre, zoom) {
        var carte = L.map(conteneur).setView(centre, zoom);
        L.tileLayer(TUILES, { maxZoom: 19, attribution: ATTRIBUTION }).addTo(carte);
        return carte;
    }

    // ---------- Carte des résultats ----------
    var conteneurCarte = document.getElementById('carte');
    var zone = document.getElementById('zone-carte');

    if (conteneurCarte && zone) {
        var carte = null;
        var calque = null;

        // Contenu de la fenêtre d'un marqueur : titre (lien), ville, prix par jour.
        function fenetre(objet) {
            var boite = document.createElement('div');
            var lien = document.createElement('a');
            lien.href = objet.lien;
            lien.textContent = objet.titre;
            lien.style.fontWeight = '700';
            boite.appendChild(lien);

            var detail = document.createElement('div');
            detail.textContent = objet.ville + ' · ' + Number(objet.prixJour).toLocaleString('fr-FR') + ' DH / jour';
            boite.appendChild(detail);
            return boite;
        }

        function afficherPoints(objets) {
            var points = objets.filter(function (o) {
                return o.latitude !== null && o.longitude !== null;
            });

            // Pas de point à montrer : la zone reste masquée et la liste prend toute la largeur.
            if (points.length === 0) {
                zone.hidden = true;
                return;
            }

            zone.hidden = false;
            if (carte === null) {
                carte = nouvelleCarte(conteneurCarte, TETOUAN, 12);
                calque = L.layerGroup().addTo(carte);
            }

            calque.clearLayers();
            var limites = [];
            points.forEach(function (objet) {
                var position = [objet.latitude, objet.longitude];
                L.marker(position).addTo(calque).bindPopup(fenetre(objet));
                limites.push(position);
            });

            // La zone vient d'être affichée : Leaflet doit recalculer sa taille.
            carte.invalidateSize();
            carte.fitBounds(limites, { padding: [30, 30], maxZoom: 15 });
        }

        // recherche.js publie ce évènement après chaque mise à jour de la liste.
        document.addEventListener('resultats:maj', function (evenement) {
            afficherPoints(evenement.detail || []);
        });
    }

    // ---------- Carte de la fiche annonce ----------
    var conteneurFiche = document.getElementById('carte-fiche');

    if (conteneurFiche) {
        var latitude = parseFloat(conteneurFiche.dataset.latitude);
        var longitude = parseFloat(conteneurFiche.dataset.longitude);

        if (!isNaN(latitude) && !isNaN(longitude)) {
            conteneurFiche.hidden = false;
            var carteFiche = nouvelleCarte(conteneurFiche, [latitude, longitude], 14);
            L.marker([latitude, longitude]).addTo(carteFiche).bindPopup(conteneurFiche.dataset.titre || '');
        }
    }
})();

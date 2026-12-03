// Carte Leaflet (tuiles OpenStreetMap) : résultats de recherche et position sur la fiche (EF-15).
// Tout texte venu de la base est inséré avec textContent, y compris dans les fenêtres (S-03).
// Aucune coordonnée personnelle n'est affichée (RG-06).
(function () {
    'use strict';

    if (typeof L === 'undefined') {
        return;
    }

    var TUILES = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
    var ATTRIBUTION = '&copy; contributeurs <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>';
    var TETOUAN = [35.5785, -5.3684];

    function nouvelleCarte(conteneur, centre, zoom, zoomControl) {
        var carte = L.map(conteneur, { zoomControl: zoomControl }).setView(centre, zoom);
        L.tileLayer(TUILES, { maxZoom: 19, attribution: ATTRIBUTION }).addTo(carte);
        return carte;
    }

    // Repère à prix (maquette 02) : l'élément est créé en JavaScript, le texte via textContent.
    function repere(objet) {
        var boite = document.createElement('div');
        boite.className = 'repere';
        boite.textContent = Number(objet.prixJour).toLocaleString('fr-FR') + ' DH';
        return L.divIcon({ className: '', html: boite, iconSize: [76, 32], iconAnchor: [38, 16] });
    }

    // ---------- Carte des résultats ----------
    var conteneurCarte = document.getElementById('carte');
    var zone = document.getElementById('zone-carte');

    if (conteneurCarte && zone) {
        var carte = null;
        var calque = null;

        // Contenu de la fenêtre d'un repère : titre (lien), ville, prix par jour.
        function fenetre(objet) {
            var boite = document.createElement('div');
            var lien = document.createElement('a');
            lien.href = objet.lien;
            lien.textContent = objet.titre;
            lien.style.fontWeight = '600';
            boite.appendChild(lien);

            var detail = document.createElement('p');
            detail.textContent = objet.ville + ' · ' + Number(objet.prixJour).toLocaleString('fr-FR') + ' DH / jour';
            boite.appendChild(detail);
            return boite;
        }

        function afficherPoints(objets) {
            var points = objets.filter(function (o) {
                return o.latitude !== null && o.longitude !== null;
            });

            // Aucun point à montrer : la zone reste masquée et la liste prend toute la largeur.
            if (points.length === 0) {
                zone.hidden = true;
                return;
            }

            zone.hidden = false;
            if (carte === null) {
                carte = nouvelleCarte(conteneurCarte, TETOUAN, 12, true);
                calque = L.layerGroup().addTo(carte);
            }

            calque.clearLayers();
            var limites = [];
            points.forEach(function (objet) {
                var position = [objet.latitude, objet.longitude];
                L.marker(position, { icon: repere(objet) }).addTo(calque).bindPopup(fenetre(objet));
                limites.push(position);
            });

            // La zone vient d'être affichée : Leaflet doit recalculer sa taille.
            carte.invalidateSize();
            carte.fitBounds(limites, { padding: [40, 40], maxZoom: 15 });
        }

        // recherche.js publie cet évènement après chaque mise à jour de la liste.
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
            var carteFiche = nouvelleCarte(conteneurFiche, [latitude, longitude], 15, false);

            // S-03 : le titre est un élément rempli avec textContent, jamais du HTML.
            var popup = document.createElement('div');
            popup.textContent = conteneurFiche.dataset.titre || '';

            var point = document.createElement('div');
            point.className = 'point';
            var icone = L.divIcon({ className: '', html: point, iconSize: [26, 26] });
            L.marker([latitude, longitude], { icon: icone }).addTo(carteFiche).bindPopup(popup);
        }
    }
})();

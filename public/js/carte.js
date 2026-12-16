// Carte Leaflet (tuiles OpenStreetMap) : résultats de recherche, sélection de ville et fiche (EF-15).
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
    var cacheVilles = {};
    var requeteGeoEnCours = null;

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

    // Sélectionne une ville depuis la carte et met à jour le champ #ville de la recherche.
    function appliquerVilleDepuisCarte(ville, latlng, carteInstance) {
        if (!ville) {
            return;
        }
        var champVille = document.getElementById('ville');
        if (champVille && champVille.value.trim().toLowerCase() !== ville.trim().toLowerCase()) {
            champVille.value = ville;
            champVille.dispatchEvent(new Event('change', { bubbles: true }));
        }
        if (carteInstance && latlng) {
            var popup = document.createElement('div');
            popup.textContent = 'Ville sélectionnée : ' + ville;
            L.popup().setLatLng(latlng).setContent(popup).openOn(carteInstance);
        }
    }

    // Géocodage inversé (Nominatim) avec cache mémoire et annulation de la requête précédente pour éviter tout 429.
    function detecterVilleParClic(latlng, carteInstance) {
        var cle = latlng.lat.toFixed(2) + ',' + latlng.lng.toFixed(2);
        if (cacheVilles[cle]) {
            appliquerVilleDepuisCarte(cacheVilles[cle], latlng, carteInstance);
            return;
        }

        if (requeteGeoEnCours) {
            requeteGeoEnCours.abort();
        }

        var xhr = new XMLHttpRequest();
        requeteGeoEnCours = xhr;
        var url = 'https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat='
            + encodeURIComponent(latlng.lat.toFixed(4))
            + '&lon=' + encodeURIComponent(latlng.lng.toFixed(4))
            + '&zoom=10&accept-language=fr';

        xhr.open('GET', url);
        xhr.setRequestHeader('Accept', 'application/json');
        xhr.onload = function () {
            requeteGeoEnCours = null;
            if (xhr.status !== 200) {
                return;
            }
            try {
                var data = JSON.parse(xhr.responseText);
                var addr = data.address || {};
                var ville = addr.city || addr.town || addr.village || addr.municipality || addr.state_district;
                if (ville) {
                    cacheVilles[cle] = ville;
                    appliquerVilleDepuisCarte(ville, latlng, carteInstance);
                }
            } catch (e) {
                // Réponse ignorée si malformée
            }
        };
        xhr.onerror = function () {
            requeteGeoEnCours = null;
        };
        xhr.send();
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

        function initialiserCarteSiBesoin() {
            if (carte !== null) {
                return;
            }
            carte = nouvelleCarte(conteneurCarte, TETOUAN, 7, true);
            calque = L.layerGroup().addTo(carte);

            // Clic libre sur la carte : détecte la ville et remplit le champ #ville.
            carte.on('click', function (evenement) {
                detecterVilleParClic(evenement.latlng, carte);
            });
        }

        function afficherPoints(objets) {
            var points = objets.filter(function (o) {
                return o.latitude !== null && o.longitude !== null;
            });

            zone.hidden = false;
            initialiserCarteSiBesoin();
            calque.clearLayers();

            if (points.length === 0) {
                carte.invalidateSize();
                return;
            }

            var limites = [];
            points.forEach(function (objet) {
                var position = [objet.latitude, objet.longitude];
                // S-03 : textContent est utilisé dans repere() et fenetre() pour éviter toute injection XSS.
                var marqueur = L.marker(position, { icon: repere(objet) })
                    .addTo(calque)
                    .bindPopup(fenetre(objet));

                // Cliquer sur un repère met à jour le champ #ville et relance la recherche.
                marqueur.on('click', function () {
                    var champVille = document.getElementById('ville');
                    if (champVille && objet.ville && champVille.value.trim().toLowerCase() !== objet.ville.trim().toLowerCase()) {
                        champVille.value = objet.ville;
                        champVille.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                });

                limites.push(position);
            });

            carte.invalidateSize();
            carte.fitBounds(limites, { padding: [40, 40], maxZoom: 14 });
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

            var popup = document.createElement('div');
            popup.textContent = conteneurFiche.dataset.titre || '';

            var point = document.createElement('div');
            point.className = 'point';
            var icone = L.divIcon({ className: '', html: point, iconSize: [26, 26] });
            L.marker([latitude, longitude], { icon: icone }).addTo(carteFiche).bindPopup(popup);
        }
    }
})();
// Pages « Publier une annonce » et « Modifier une annonce » : aperçu des photos, ville libre et carte

// --- Photos (5 maximum) ---
const champPhotos = document.getElementById('photos');
const grille = document.getElementById('grille-photos');
const compteur = document.getElementById('compteur-photos');

// en modification : photos déjà enregistrées ({ id, url }), qu'on peut retirer une par une
let photosExistantes = JSON.parse(grille.dataset.photos || '[]');

// photos choisies : chaque nouveau choix s'ajoute aux précédents (5 au maximum en tout)
let selection = [];

// le champ fichier envoie seulement les photos de « selection »
function mettreAJourChamp() {
    const dt = new DataTransfer();
    selection.forEach(function (fichier) { dt.items.add(fichier); });
    champPhotos.files = dt.files;
}

// une case vide avec un + : elle ouvre le choix des fichiers
function caseAjout() {
    const ajout = document.createElement('label');
    ajout.className = 'case-photo case-ajout';
    ajout.htmlFor = 'photos';
    ajout.textContent = '+';
    return ajout;
}

// une case avec la photo et un bouton × qui appelle « retirer »
function casePhoto(source, retirer) {
    const caseImg = document.createElement('div');
    caseImg.className = 'case-photo';
    const img = document.createElement('img');
    img.src = source;
    const bouton = document.createElement('button');
    bouton.type = 'button';
    bouton.className = 'retirer-photo';
    bouton.textContent = '×';
    bouton.setAttribute('aria-label', 'Retirer cette photo');
    bouton.addEventListener('click', retirer);
    caseImg.appendChild(img);
    caseImg.appendChild(bouton);
    return caseImg;
}

function afficherPhotos() {
    grille.innerHTML = '';

    // d'abord les photos déjà enregistrées
    photosExistantes.forEach(function (photo) {
        grille.appendChild(casePhoto(photo.url, function () {
            // le numéro de la photo part avec le formulaire, le serveur la supprimera
            const cache = document.createElement('input');
            cache.type = 'hidden';
            cache.name = 'photos_supprimees[]';
            cache.value = photo.id;
            champPhotos.after(cache);

            photosExistantes = photosExistantes.filter(function (p) { return p.id !== photo.id; });
            afficherPhotos();
        }));
    });

    // puis les nouvelles photos choisies
    selection.forEach(function (fichier, numero) {
        grille.appendChild(casePhoto(URL.createObjectURL(fichier), function () {
            selection.splice(numero, 1);
            mettreAJourChamp();
            afficherPhotos();
        }));
    });

    const total = photosExistantes.length + selection.length;
    for (let i = total; i < 5; i++) {
        grille.appendChild(caseAjout());
    }

    compteur.textContent = total + ' sur 5';
}

champPhotos.addEventListener('change', function () {
    const nouvelles = Array.from(champPhotos.files);
    const places = 5 - photosExistantes.length;

    if (selection.length + nouvelles.length > places) {
        alert('5 photos au maximum.');
    }

    // on ajoute les nouvelles photos à la suite, sans dépasser 5 en tout
    selection = selection.concat(nouvelles).slice(0, places);
    mettreAJourChamp();
    afficherPhotos();
});

// au chargement : 5 cases vides (ou les photos de l'annonce)
champPhotos.dispatchEvent(new Event('change'));

// --- Carte (Leaflet) et sélection de ville (proposées + option « Autre… ») ---
const champLat = document.getElementById('latitude');
const champLng = document.getElementById('longitude');
const selectVille = document.getElementById('choix-ville');
const champVille = document.getElementById('ville');

const COORDONNEES_VILLES = {
    'tétouan': [35.5785, -5.3684],
    'tanger': [35.7595, -5.8340],
    'rabat': [34.0209, -6.8416],
    'casablanca': [33.5731, -7.5898],
    'fès': [34.0331, -5.0003],
    'marrakech': [31.6295, -7.9811],
};

const depart = champLat.value ? [parseFloat(champLat.value), parseFloat(champLng.value)] : [35.5785, -5.3684];

const carte = L.map('carte', { zoomControl: false }).setView(depart, 14);
carte.attributionControl.setPrefix('Leaflet');
L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '© OpenStreetMap',
}).addTo(carte);

// point rond noir (classe point-carte dans annonces.css)
const icone = L.divIcon({ className: '', html: '<div class="point-carte"></div>', iconSize: [26, 26], iconAnchor: [13, 13] });
let point = champLat.value ? L.marker(depart, { icon: icone }).addTo(carte) : null;

const cacheGeocode = {};
let minuteurRechercheVille = null;
let requeteGeo = null;

function centrerCarteSurVille(nomVille) {
    const cle = (nomVille || '').trim().toLowerCase();
    if (cle.length < 2) {
        return;
    }

    if (COORDONNEES_VILLES[cle]) {
        carte.setView(COORDONNEES_VILLES[cle], 13);
        return;
    }

    if (cacheGeocode[cle]) {
        carte.setView(cacheGeocode[cle], 13);
        return;
    }

    if (requeteGeo) {
        requeteGeo.abort();
    }

    const xhr = new XMLHttpRequest();
    requeteGeo = xhr;
    const url = 'https://nominatim.openstreetmap.org/search?format=jsonv2&limit=1&countrycodes=ma&accept-language=fr&q='
        + encodeURIComponent(nomVille.trim());

    xhr.open('GET', url);
    xhr.setRequestHeader('Accept', 'application/json');
    xhr.onload = function () {
        requeteGeo = null;
        if (xhr.status !== 200) {
            return;
        }
        try {
            const resultats = JSON.parse(xhr.responseText);
            if (Array.isArray(resultats) && resultats.length > 0) {
                const coords = [parseFloat(resultats[0].lat), parseFloat(resultats[0].lon)];
                cacheGeocode[cle] = coords;
                carte.setView(coords, 13);
            }
        } catch (e) {
            // Réponse ignorée si malformée
        }
    };
    xhr.onerror = function () {
        requeteGeo = null;
    };
    xhr.send();
}

// Changement dans la liste déroulante
selectVille.addEventListener('change', function () {
    if (selectVille.value === '__autre__') {
        champVille.style.display = '';
        if (COORDONNEES_VILLES[champVille.value.trim().toLowerCase()]) {
            champVille.value = '';
        }
        champVille.focus();
    } else {
        champVille.style.display = 'none';
        champVille.value = selectVille.value;
        centrerCarteSurVille(selectVille.value);
    }
});

// Saisie libre dans le champ « Autre… » : recentre la carte après un court délai
champVille.addEventListener('input', function () {
    clearTimeout(minuteurRechercheVille);
    minuteurRechercheVille = setTimeout(function () {
        centrerCarteSurVille(champVille.value);
    }, 450);
});

champVille.addEventListener('change', function () {
    centrerCarteSurVille(champVille.value);
});

// Clic sur la carte : place uniquement le marqueur GPS (sans écraser la ville choisie)
carte.on('click', function (e) {
    if (point) {
        point.setLatLng(e.latlng);
    } else {
        point = L.marker(e.latlng, { icon: icone }).addTo(carte);
    }
    champLat.value = e.latlng.lat.toFixed(7);
    champLng.value = e.latlng.lng.toFixed(7);
});

// Au chargement : si une ville personnalisée est déjà saisie (modification), centrer la carte dessus
if (!champLat.value && champVille.value) {
    centrerCarteSurVille(champVille.value);
}
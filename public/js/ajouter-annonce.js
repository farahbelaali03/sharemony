// Pages « Publier une annonce » et « Modifier une annonce » : aperçu des photos, ville libre et carte

// --- Photos (5 maximum) ---
const champPhotos = document.getElementById('photos');
const grille = document.getElementById('grille-photos');
const compteur = document.getElementById('compteur-photos');

// en modification : adresses des photos déjà enregistrées
const photosExistantes = grille.dataset.photos ? grille.dataset.photos.split(' ') : [];

champPhotos.addEventListener('change', function () {
    let fichiers = Array.from(champPhotos.files);

    if (fichiers.length > 5) {
        alert('5 photos au maximum.');
        champPhotos.value = '';
        fichiers = [];
    }

    // sans nouveau choix, on montre les photos déjà enregistrées
    const sources = fichiers.length > 0
        ? fichiers.map(function (fichier) { return URL.createObjectURL(fichier); })
        : photosExistantes;

    grille.innerHTML = '';
    sources.forEach(function (source) {
        const caseImg = document.createElement('label');
        caseImg.className = 'case-photo';
        caseImg.htmlFor = 'photos';
        const img = document.createElement('img');
        img.src = source;
        caseImg.appendChild(img);
        grille.appendChild(caseImg);
    });

    // cases vides avec un + pour (re)choisir les photos
    for (let i = sources.length; i < 5; i++) {
        const ajout = document.createElement('label');
        ajout.className = 'case-photo case-ajout';
        ajout.htmlFor = 'photos';
        ajout.textContent = '+';
        grille.appendChild(ajout);
    }

    compteur.textContent = sources.length + ' sur 5';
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

function placerRepere(latlng) {
    if (point) {
        point.setLatLng(latlng);
    } else {
        point = L.marker(latlng, { icon: icone }).addTo(carte);
    }
    champLat.value = Number(latlng.lat).toFixed(7);
    champLng.value = Number(latlng.lng).toFixed(7);
}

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

function synchroniserDepuisNomVille(nomVille) {
    if (!nomVille) {
        return;
    }
    const nettoye = nomVille.trim();
    const optionCorrespondante = Array.from(selectVille.options).find(function (opt) {
        return opt.value !== '__autre__' && opt.value.toLowerCase() === nettoye.toLowerCase();
    });

    if (optionCorrespondante) {
        selectVille.value = optionCorrespondante.value;
        champVille.value = optionCorrespondante.value;
        champVille.style.display = 'none';
    } else {
        selectVille.value = '__autre__';
        champVille.value = nettoye;
        champVille.style.display = '';
    }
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

// Clic sur la carte : place le point et détecte automatiquement la ville
carte.on('click', function (e) {
    placerRepere(e.latlng);

    const url = 'https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat='
        + encodeURIComponent(e.latlng.lat.toFixed(4))
        + '&lon=' + encodeURIComponent(e.latlng.lng.toFixed(4))
        + '&zoom=10&accept-language=fr';

    const xhr = new XMLHttpRequest();
    xhr.open('GET', url);
    xhr.setRequestHeader('Accept', 'application/json');
    xhr.onload = function () {
        if (xhr.status !== 200) {
            return;
        }
        try {
            const data = JSON.parse(xhr.responseText);
            const addr = data.address || {};
            const ville = addr.city || addr.town || addr.village || addr.municipality || addr.state_district;
            if (ville) {
                synchroniserDepuisNomVille(ville);
            }
        } catch (err) {
            // Réponse ignorée si malformée
        }
    };
    xhr.send();
});

// Au chargement : si une ville personnalisée est déjà saisie (modification), centrer la carte dessus
if (!champLat.value && champVille.value) {
    centrerCarteSurVille(champVille.value);
}
// Pages « Publier une annonce » et « Modifier une annonce » : aperçu des photos et carte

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

// --- Carte (Leaflet) : un clic place le point et remplit latitude / longitude ---
const champLat = document.getElementById('latitude');
const champLng = document.getElementById('longitude');
const depart = champLat.value ? [champLat.value, champLng.value] : [35.5785, -5.3684]; // Tétouan

const carte = L.map('carte', { zoomControl: false }).setView(depart, 14);
carte.attributionControl.setPrefix('Leaflet');
L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '© OpenStreetMap',
}).addTo(carte);

// point rond noir (classe point-carte dans annonces.css)
const icone = L.divIcon({ className: '', html: '<div class="point-carte"></div>', iconSize: [26, 26], iconAnchor: [13, 13] });
let point = champLat.value ? L.marker(depart, { icon: icone }).addTo(carte) : null;

carte.on('click', function (e) {
    if (point) {
        point.setLatLng(e.latlng);
    } else {
        point = L.marker(e.latlng, { icon: icone }).addTo(carte);
    }
    champLat.value = e.latlng.lat.toFixed(7);
    champLng.value = e.latlng.lng.toFixed(7);
});

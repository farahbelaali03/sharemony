// Pages « Publier une annonce » et « Modifier une annonce » : aperçu des photos et carte

// --- Photos (5 maximum) ---
const champPhotos = document.getElementById('photos');
const grille = document.getElementById('grille-photos');
const compteur = document.getElementById('compteur-photos');

// en modification : adresses des photos déjà enregistrées
const photosExistantes = grille.dataset.photos ? grille.dataset.photos.split(' ') : [];

// photos choisies : chaque nouveau choix s'ajoute aux précédents (5 au maximum)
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

function afficherPhotos() {
    grille.innerHTML = '';

    // en modification, sans nouveau choix : on montre les photos déjà enregistrées
    // (un clic dessus permet d'en choisir de nouvelles qui les remplaceront)
    if (selection.length === 0 && photosExistantes.length > 0) {
        photosExistantes.forEach(function (source) {
            const caseImg = caseAjout();
            caseImg.className = 'case-photo';
            caseImg.textContent = '';
            const img = document.createElement('img');
            img.src = source;
            caseImg.appendChild(img);
            grille.appendChild(caseImg);
        });
        for (let i = photosExistantes.length; i < 5; i++) {
            grille.appendChild(caseAjout());
        }
        compteur.textContent = photosExistantes.length + ' sur 5';
        return;
    }

    // photos choisies, chacune avec un bouton × pour la retirer
    selection.forEach(function (fichier, numero) {
        const caseImg = document.createElement('div');
        caseImg.className = 'case-photo';
        const img = document.createElement('img');
        img.src = URL.createObjectURL(fichier);
        const retirer = document.createElement('button');
        retirer.type = 'button';
        retirer.className = 'retirer-photo';
        retirer.textContent = '×';
        retirer.setAttribute('aria-label', 'Retirer cette photo');
        retirer.addEventListener('click', function () {
            selection.splice(numero, 1);
            mettreAJourChamp();
            afficherPhotos();
        });
        caseImg.appendChild(img);
        caseImg.appendChild(retirer);
        grille.appendChild(caseImg);
    });

    for (let i = selection.length; i < 5; i++) {
        grille.appendChild(caseAjout());
    }

    compteur.textContent = selection.length + ' sur 5';
}

champPhotos.addEventListener('change', function () {
    const nouvelles = Array.from(champPhotos.files);

    if (selection.length + nouvelles.length > 5) {
        alert('5 photos au maximum.');
    }

    // on ajoute les nouvelles photos à la suite, sans dépasser 5
    selection = selection.concat(nouvelles).slice(0, 5);
    mettreAJourChamp();
    afficherPhotos();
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

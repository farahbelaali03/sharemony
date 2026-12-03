// Recherche avec filtres sans rechargement de page (EF-13 à EF-15).
// Séquence « Recherche avec filtres (AJAX) » : navigateur -> XMLHttpRequest -> GET /Recherche/filtrer -> JSON.
// Tout le texte est inséré avec textContent (S-03) : jamais de innerHTML avec des données.
(function () {
    'use strict';

    var formulaire = document.getElementById('form-recherche');
    if (!formulaire) {
        return;
    }

    var liste = document.getElementById('liste-resultats');
    var compteur = document.getElementById('compteur');
    var pagination = document.getElementById('pagination');
    var erreurRecherche = document.getElementById('erreur-recherche');
    var erreurDates = document.getElementById('erreur-dates');
    var champPage = document.getElementById('champ-page');
    var minuteur = null;

    function el(balise, classe, texte) {
        var noeud = document.createElement(balise);
        if (classe) {
            noeud.className = classe;
        }
        if (texte !== undefined && texte !== null) {
            noeud.textContent = texte;
        }
        return noeud;
    }

    function format(nombre) {
        return Number(nombre).toLocaleString('fr-FR', { maximumFractionDigits: 0 });
    }

    function noteTexte(note) {
        return note === null ? 'Pas encore noté' : '★ ' + Number(note).toFixed(1).replace('.', ',');
    }

    // Contrôle côté navigateur (confort) : la validation du serveur reste la référence (RG-04).
    function validerDates() {
        var debut = formulaire.elements.debut.value;
        var fin = formulaire.elements.fin.value;
        var message = '';
        var aujourdhui = new Date().toISOString().slice(0, 10);

        if ((debut && !fin) || (!debut && fin)) {
            message = 'Indiquez la date de début et la date de fin.';
        } else if (debut && debut < aujourdhui) {
            message = 'La date de début ne peut pas être passée.';
        } else if (debut && fin && fin < debut) {
            message = 'La date de fin doit être le jour du début ou après.';
        }

        erreurDates.textContent = message;
        return message === '';
    }

    function parametres() {
        var recherche = new URLSearchParams();
        new FormData(formulaire).forEach(function (valeur, cle) {
            if (valeur !== '') {
                recherche.append(cle, valeur);
            }
        });
        return recherche;
    }

    function carte(objet) {
        var lien = el('a', 'resultat');
        lien.href = objet.lien;

        var photo = el('div', 'resultat-photo');
        if (objet.photo) {
            var image = document.createElement('img');
            image.src = objet.photo;
            image.alt = objet.titre;
            image.loading = 'lazy';
            photo.appendChild(image);
        } else {
            photo.appendChild(el('span', 'photo-vide', 'Photo à venir'));
        }
        lien.appendChild(photo);

        // Colonne centrale : premium, titre, état de l'objet, ville, propriétaire (maquette 02).
        var corps = el('div', 'resultat-corps');
        if (objet.premium) {
            corps.appendChild(el('span', 'resultat-meta', '★ Premium'));
        }
        corps.appendChild(el('h3', 'resultat-titre', objet.titre));
        corps.appendChild(el('p', 'resultat-ligne',
            noteTexte(objet.noteObjet) + (objet.noteObjet !== null ? ' état de l\u2019objet' : '')));
        corps.appendChild(el('p', 'resultat-ligne muet', objet.ville));
        corps.appendChild(el('p', 'resultat-ligne', objet.surnom + ' ' + noteTexte(objet.notePartenaire)));
        if (objet.livraison) {
            corps.appendChild(el('p', 'resultat-ligne muet', 'Livraison possible'));
        }
        lien.appendChild(corps);

        var prix = el('div', 'resultat-prix');
        var ligne = el('p');
        ligne.appendChild(el('strong', 'prix', format(objet.prixJour) + ' DH'));
        ligne.appendChild(document.createTextNode(' / jour'));
        prix.appendChild(ligne);
        if (objet.total !== null) {
            prix.appendChild(el('span', null, format(objet.total) + ' DH les ' + objet.jours + ' jours'));
        }
        prix.appendChild(el('span', 'bouton bouton-petit', 'Voir'));
        lien.appendChild(prix);

        return lien;
    }

    function boutonPage(texte, page, courant, desactive) {
        var bouton = el('button', null, texte);
        bouton.type = 'button';
        bouton.disabled = desactive;
        if (courant) {
            bouton.setAttribute('aria-current', 'page');
        }
        bouton.addEventListener('click', function () {
            champPage.value = page;
            charger();
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
        return bouton;
    }

    function afficherPagination(page, derniere) {
        pagination.textContent = '';
        if (derniere <= 1) {
            return;
        }
        pagination.appendChild(boutonPage('‹', page - 1, false, page <= 1));
        for (var i = 1; i <= derniere; i++) {
            pagination.appendChild(boutonPage(String(i), i, i === page, false));
        }
        pagination.appendChild(boutonPage('›', page + 1, false, page >= derniere));
    }

    function afficher(donnees) {
        liste.textContent = '';
        erreurRecherche.textContent = '';

        if (donnees.total === 0) {
            compteur.textContent = '';
            liste.appendChild(el('p', 'muet', 'Aucun objet disponible sur cette période.'));
        } else {
            compteur.textContent = donnees.total + (donnees.total > 1 ? ' instruments disponibles' : ' instrument disponible')
                + (formulaire.elements.debut.value ? ' sur toute la période' : '');
            donnees.objets.forEach(function (objet) {
                liste.appendChild(carte(objet));
            });
        }

        afficherPagination(donnees.page, donnees.dernierePage);

        // La carte (carte.js) écoute cet évènement et replace les points.
        document.dispatchEvent(new CustomEvent('resultats:maj', { detail: donnees.objets }));
    }

    function charger() {
        if (!validerDates()) {
            return;
        }

        var recherche = parametres();
        window.history.replaceState(null, '', formulaire.getAttribute('action') + '?' + recherche.toString());

        var requete = new XMLHttpRequest();
        requete.open('GET', formulaire.dataset.urlFiltrer + '?' + recherche.toString());
        requete.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        requete.setRequestHeader('Accept', 'application/json');

        requete.onload = function () {
            if (requete.status === 200) {
                afficher(JSON.parse(requete.responseText));
            } else if (requete.status === 422) {
                var reponse = JSON.parse(requete.responseText);
                var premiere = Object.keys(reponse.errors || {})[0];
                erreurDates.textContent = premiere ? reponse.errors[premiere][0] : 'Recherche invalide.';
            } else {
                erreurRecherche.textContent = 'Une erreur est survenue. Réessayez dans un instant.';
            }
        };
        requete.onerror = function () {
            erreurRecherche.textContent = 'Connexion impossible. Réessayez dans un instant.';
        };
        requete.send();
    }

    formulaire.addEventListener('submit', function (evenement) {
        evenement.preventDefault();
        champPage.value = 1;
        charger();
    });

    formulaire.addEventListener('change', function () {
        champPage.value = 1;
        charger();
    });
    formulaire.elements.ville.addEventListener('input', function () {
        window.clearTimeout(minuteur);
        minuteur = window.setTimeout(function () {
            champPage.value = 1;
            charger();
        }, 400);
    });

    charger();
})();

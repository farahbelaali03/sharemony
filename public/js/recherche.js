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
    var boutonFiltres = document.getElementById('bouton-filtres');
    var panneauFiltres = document.getElementById('panneau-filtres');
    var fermerFiltres = document.getElementById('fermer-filtres');
    var badgeFiltres = document.getElementById('badge-filtres');
    var minuteur = null;
    var requeteEnCours = null;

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

    function noteCourte(note) {
        return note === null ? null : '★ ' + Number(note).toFixed(1).replace('.', ',');
    }

    // Squelettes de chargement animés à la place de « Chargement… »
    function afficherSquelettes() {
        liste.textContent = '';
        for (var i = 0; i < 4; i++) {
            var carte = el('div', 'resultat resultat-squelette');
            carte.appendChild(el('div', 'squelette-bloc squelette-photo'));
            var corps = el('div', 'resultat-corps');
            corps.appendChild(el('div', 'squelette-bloc squelette-ligne-grande'));
            corps.appendChild(el('div', 'squelette-bloc squelette-ligne-moyenne'));
            corps.appendChild(el('div', 'squelette-bloc squelette-ligne-petite'));
            carte.appendChild(corps);
            liste.appendChild(carte);
        }
    }

    // Met à jour le compteur sur le bouton « Filtres (n) » sur téléphone
    function majCompteurFiltres() {
        if (!badgeFiltres) {
            return;
        }
        var nb = 0;
        if (formulaire.elements.prixMin && formulaire.elements.prixMin.value !== '') nb++;
        if (formulaire.elements.prixMax && formulaire.elements.prixMax.value !== '') nb++;
        if (formulaire.elements.notePartenaireMin && formulaire.elements.notePartenaireMin.value !== '') nb++;
        if (formulaire.elements.noteObjetMin && formulaire.elements.noteObjetMin.value !== '') nb++;
        if (formulaire.elements.livraison && formulaire.elements.livraison.checked) nb++;
        if (formulaire.elements.tri && formulaire.elements.tri.value !== 'prix_asc') nb++;

        badgeFiltres.textContent = nb > 0 ? '(' + nb + ')' : '';
    }

    // Tiroir de filtres sur téléphone
    if (boutonFiltres && panneauFiltres) {
        boutonFiltres.addEventListener('click', function () {
            var ouvert = panneauFiltres.classList.toggle('ouvert');
            boutonFiltres.setAttribute('aria-expanded', ouvert ? 'true' : 'false');
        });
        if (fermerFiltres) {
            fermerFiltres.addEventListener('click', function () {
                panneauFiltres.classList.remove('ouvert');
                boutonFiltres.setAttribute('aria-expanded', 'false');
            });
        }
    }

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

    // Ligne de résultat condensée : Premium, Titre, « Ville · Propriétaire ★ 5,0 · Livraison », Prix.
    function carte(objet) {
        var lien = el('a', 'resultat carte-objet');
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

        var corps = el('div', 'resultat-corps');
        if (objet.premium) {
            corps.appendChild(el('span', 'resultat-meta', '★ Premium'));
        }
        corps.appendChild(el('h3', 'resultat-titre', objet.titre));

        var infos = [objet.ville];
        if (objet.surnom) {
            var notePart = noteCourte(objet.notePartenaire);
            infos.push(objet.surnom + (notePart ? ' ' + notePart : ''));
        }
        var noteObj = noteCourte(objet.noteObjet);
        if (noteObj) {
            infos.push('Objet ' + noteObj);
        }
        if (objet.livraison) {
            infos.push('Livraison');
        }
        corps.appendChild(el('p', 'resultat-ligne muet', infos.join(' · ')));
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
            compteur.textContent = '0 instrument trouvé';
            var vide = el('div', 'etat-vide');
            vide.appendChild(el('p', 'muet', 'Aucun instrument ne correspond à ces critères pour le moment.'));
            var reset = el('button', 'bouton bouton-petit', 'Réinitialiser les filtres');
            reset.type = 'button';
            reset.addEventListener('click', function () {
                formulaire.reset();
                if (formulaire.elements.ville) {
                    formulaire.elements.ville.value = '';
                }
                champPage.value = 1;
                charger();
            });
            vide.appendChild(reset);
            liste.appendChild(vide);
        } else {
            compteur.textContent = donnees.total + (donnees.total > 1 ? ' instruments disponibles' : ' instrument disponible')
                + (formulaire.elements.debut.value ? ' sur toute la période' : '');
            donnees.objets.forEach(function (objet) {
                liste.appendChild(carte(objet));
            });
        }

        afficherPagination(donnees.page, donnees.dernierePage);
        document.dispatchEvent(new CustomEvent('resultats:maj', { detail: donnees.objets || [] }));
    }

    function charger() {
        majCompteurFiltres();

        if (!validerDates()) {
            return;
        }

        // Annule toute requête encore en cours pour éviter l'empilement et les erreurs 429
        if (requeteEnCours) {
            requeteEnCours.abort();
        }

        afficherSquelettes();

        var recherche = parametres();
        window.history.replaceState(null, '', formulaire.getAttribute('action') + '?' + recherche.toString());

        var requete = new XMLHttpRequest();
        requeteEnCours = requete;
        requete.open('GET', formulaire.dataset.urlFiltrer + '?' + recherche.toString());
        requete.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        requete.setRequestHeader('Accept', 'application/json');

        requete.onload = function () {
            requeteEnCours = null;
            if (requete.status === 200) {
                afficher(JSON.parse(requete.responseText));
            } else if (requete.status === 422) {
                liste.textContent = '';
                var reponse = JSON.parse(requete.responseText);
                var premiere = Object.keys(reponse.errors || {})[0];
                erreurDates.textContent = premiere ? reponse.errors[premiere][0] : 'Recherche invalide.';
            } else if (requete.status === 429) {
                liste.textContent = '';
                erreurRecherche.textContent = 'Trop de recherches rapides. Patientez quelques secondes avant de réessayer.';
            } else {
                liste.textContent = '';
                erreurRecherche.textContent = 'Une erreur est survenue. Réessayez dans un instant.';
            }
        };
        requete.onerror = function () {
            requeteEnCours = null;
            liste.textContent = '';
            erreurRecherche.textContent = 'Connexion impossible. Réessayez dans un instant.';
        };
        requete.send();
    }

    formulaire.addEventListener('submit', function (evenement) {
        evenement.preventDefault();
        champPage.value = 1;
        if (panneauFiltres) {
            panneauFiltres.classList.remove('ouvert');
        }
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
        }, 550);
    });

    charger();
})();
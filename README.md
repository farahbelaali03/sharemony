<p align="center">
  <picture>
    <img src="public/images/logo.svg" alt="Sharemony" width="80">
  </picture>
</p>

<h3 align="center">Chaque instrument mérite d'être joué.</h3>

<p align="center">
  Application web de location d'instruments de musique entre particuliers.<br>
  Un violon pour un concert, un oud pour un mariage, une sono pour une soirée : on loue près de chez soi, au jour près.
</p>

<p align="center">
  🌐 <b>Site en ligne :</b> <a href="https://sharemony.alwaysdata.net">sharemony.alwaysdata.net</a>
</p>

<p align="center">
  <img src="https://img.shields.io/badge/version-1.0.0-9A7B4F?style=for-the-badge" alt="Version 1.0.0">
  <img src="https://img.shields.io/badge/Laravel-13-FF2D20?style=for-the-badge&logo=laravel&logoColor=white" alt="Laravel 13">
  <img src="https://img.shields.io/badge/PHP-8.4-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP 8.4">
  <img src="https://img.shields.io/badge/MySQL-XAMPP-4479A1?style=for-the-badge&logo=mysql&logoColor=white" alt="MySQL">
  <img src="https://img.shields.io/badge/tests-282-2E7D32?style=for-the-badge" alt="282 tests">
</p>

<p align="center">
  <a href="#-présentation">Présentation</a> ·
  <a href="#-fonctionnalités">Fonctionnalités</a> ·
  <a href="#-aperçu">Aperçu</a> ·
  <a href="#-conception">Conception</a> ·
  <a href="#-installation">Installation</a> ·
  <a href="#-tests">Tests</a> ·
  <a href="#-équipe">Équipe</a>
</p>

---

## 🎻 Présentation

Beaucoup d'instruments dorment dans des placards pendant que d'autres musiciens en cherchent un pour quelques jours. **Sharemony** (de *share* et *harmony*) met ces deux personnes en relation.

Avec **un seul compte**, chaque membre peut :

- **louer** : chercher par ville, par dates et par famille d'instruments, et ne voir que les instruments **libres sur toute la période choisie** ;
- **publier** ses propres instruments avec leurs photos, leur prix par jour, leur caution et leur période de disponibilité.

Le propriétaire accepte ou refuse chaque demande, les deux membres peuvent échanger des messages, puis chacun évalue l'autre après la location.

Les instruments sont classés en six familles : Cordes, Vents, Percussions, Claviers, Instruments traditionnels, Sonorisation et DJ.

## 👥 Les acteurs

| Acteur | Ce qu'il peut faire |
|---|---|
| 🌐 **Visiteur** | Consulter l'accueil, rechercher des instruments, voir une annonce et le profil public de son propriétaire, créer un compte |
| 🎸 **Membre** | Louer **et** publier : réserver, annuler, traiter les demandes reçues, gérer ses annonces, demander l'option premium, échanger des messages, évaluer après la location, créer des alertes, modifier son profil |
| 🛡️ **Administrateur** | Valider ou refuser les nouvelles annonces, traiter les demandes premium, gérer les familles d'instruments, activer ou désactiver un compte, retirer une annonce |
| ⚙️ **Système** | Emails et notifications automatiques, alertes aux abonnés, tâche quotidienne (fin des locations, demandes expirées, fin des options premium, relances et publication des avis) |

## ✨ Fonctionnalités

| Module | Fonctionnalités |
|---|---|
| Comptes | Inscription, connexion avec un **code à six chiffres** envoyé par email, mot de passe oublié, modification du profil et du mot de passe, un seul compte pour louer et publier |
| Recherche | Recherche par ville, dates et famille ; filtres de prix, de note et de livraison sans recharger la page ; **carte des résultats** (position approximative, l'adresse n'est jamais affichée) |
| Alertes | Abonnement à une famille d'instruments et/ou à une ville : le membre est prévenu quand une annonce qui l'intéresse est mise en ligne |
| Annonces | Publication avec 1 à 5 photos, modification, archivage et republication ; chaque nouvelle annonce est **validée par l'administrateur** avant d'être visible |
| Option premium | Demande de 7, 15 ou 30 jours pour apparaître en tête des résultats, traitée par l'administrateur ; offerte pendant le lancement (prix prévus : 29, 49 et 89 DH) |
| Fiches | Fiche détaillée d'une annonce et **profil public** du propriétaire (avis et annonces en ligne) |
| Réservations | Prix total calculé automatiquement, aucune double réservation possible, acceptation ou refus par le propriétaire, annulation par le client avant la date de début ; téléphone du propriétaire communiqué après acceptation |
| Échanges | **Messagerie** entre membres au sujet d'une annonce, **notifications** avec le nombre de non lues, emails aux moments importants |
| Avis | **Avis croisés** après la location, avec des **notes par critère** selon la famille (par exemple état des cordes et accordage pour les cordes) ; relances trois et six jours après la fin ; publication quand les deux ont répondu ou une semaine après la fin |
| Administration | Validation des annonces et des demandes premium, familles d'instruments, activation et désactivation des comptes, retrait d'annonces avec sa raison ; le membre concerné est prévenu par email |
| Système | Tâche quotidienne `sharemony:quotidienne` : fin des locations, demandes sans réponse, fin des options premium, relances et publication des avis |
| Interface | Affichage adapté au téléphone et à la tablette, pages d'erreur en français |

### Perspectives

Paiement en ligne de l'option premium, signalement d'une annonce, compte professionnel pour les magasins de musique, application mobile.

## 📸 Aperçu

### Accueil

<p align="center"><img src="docs/images/capture-accueil.jpg" alt="Page d'accueil" width="900"></p>

### Recherche et carte

Seuls les instruments disponibles sur toute la période sont affichés. Les prix apparaissent aussi sur la carte.

<p align="center"><img src="docs/images/capture-recherche.jpg" alt="Résultats de recherche avec la carte" width="900"></p>

### Fiche d'une annonce et demandes reçues

<table>
  <tr>
    <td width="50%" align="center"><img src="docs/images/capture-fiche.jpg" alt="Fiche d'une annonce"><br><sub><b>Fiche annonce</b> : photos, caution, disponibilité, réservation et question au propriétaire</sub></td>
    <td width="50%" align="center"><img src="docs/images/capture-demandes.jpg" alt="Demandes reçues"><br><sub><b>Demandes reçues</b> : accepter ou refuser, téléphone visible après acceptation</sub></td>
  </tr>
</table>

### Double authentification et administration

<table>
  <tr>
    <td width="36%" align="center"><img src="docs/images/capture-code.jpg" alt="Saisie du code de connexion"><br><sub><b>Code de connexion</b> reçu par email, valable 10 minutes</sub></td>
    <td width="64%" align="center"><img src="docs/images/capture-admin.jpg" alt="Espace administrateur"><br><sub><b>Administration</b> : retrait d'une annonce avec sa raison</sub></td>
  </tr>
</table>

### Sur téléphone

<p align="center">
  <img src="docs/images/capture-mobile-accueil.jpg" alt="Accueil sur téléphone" width="260">
  &nbsp;&nbsp;&nbsp;
  <img src="docs/images/capture-mobile-fiche.jpg" alt="Fiche annonce sur téléphone" width="260">
</p>

<details>
<summary><b>Voir les maquettes de départ</b></summary>
<br>
<table>
  <tr>
    <td width="33%" align="center"><img src="docs/images/maquette-accueil.jpg" alt="Maquette de l'accueil"><br><sub><b>Accueil</b></sub></td>
    <td width="33%" align="center"><img src="docs/images/maquette-fiche-annonce.jpg" alt="Maquette de la fiche annonce"><br><sub><b>Fiche annonce</b></sub></td>
    <td width="33%" align="center"><img src="docs/images/maquette-publier-annonce.jpg" alt="Maquette de la publication"><br><sub><b>Publier une annonce</b></sub></td>
  </tr>
</table>
</details>

## 🧩 Conception

### Architecture MVC

```mermaid
flowchart LR
    U(["Navigateur"]) -->|"requête HTTP"| R["routes/web.php"]
    R --> M{"Middleware<br>auth, rôle"}
    M --> C["Contrôleur<br>ObjetsController,<br>ReservationsController..."]
    C -->|"validation"| F["Form Request"]
    C <-->|"Eloquent"| Mo[("Modèles<br>Objet, Reservation,<br>Utilisateur...")]
    Mo <--> DB[("MySQL")]
    C -->|"emails, notifications"| A["Service Agent"]
    C -->|"données"| V["Vue Blade"]
    V -->|"HTML, CSS, JS"| U
```

### Cas d'utilisation

Ce que chaque acteur peut faire dans l'application.

<details>
<summary><b>Afficher le diagramme de cas d'utilisation</b> (visiteur, membre, administrateur, système)</summary>
<br>
<p align="center"><img src="docs/images/cas-utilisation.png" alt="Diagramme de cas d'utilisation" width="760"></p>
</details>

### Modèle logique des données

<p align="center"><img src="docs/images/mld.png" alt="Modèle logique des données" width="820"></p>

### Séquence « Publier une annonce »

<p align="center"><img src="docs/images/sequence-publier.png" alt="Diagramme de séquence Publier une annonce" width="900"></p>

### Séquence « Réserver un instrument »

La réservation se fait dans une transaction : l'annonce est verrouillée, puis on vérifie qu'aucune autre demande ne chevauche les dates avant d'enregistrer.

<p align="center"><img src="docs/images/sequence-reserver.png" alt="Diagramme de séquence Réserver un instrument" width="900"></p>

### Cycle de vie d'une réservation

<p align="center"><img src="docs/images/etats-reservation.png" alt="Diagramme d'états de la réservation" width="820"></p>

## 🛠️ Technologies

| Couche | Choix |
|---|---|
| Framework | Laravel 13, architecture MVC |
| Langage | PHP 8.4 |
| Base de données | MySQL (XAMPP), migrations et seeders Laravel |
| Vues | Blade, CSS et JavaScript sans framework (fichiers dans `public/`) |
| Carte | Leaflet et OpenStreetMap |
| Emails | Gmail (SMTP) en ligne, fichier de log en local |
| Hébergement | alwaysdata |
| Tests | PHPUnit (tests de fonctionnalités et tests unitaires) |
| Organisation | GitHub, Trello, Slack, Balsamiq, Lucidchart |

## 🚀 Installation

**Prérequis :** XAMPP (Apache et MySQL), PHP 8.4, Composer, Git.

1. Cloner le dépôt :
   ```bash
   cd C:\xampp\htdocs
   git clone https://github.com/farahbelaali03/sharemony.git
   cd sharemony
   ```
2. Installer les dépendances :
   ```bash
   composer install
   ```
3. Copier le fichier de configuration et générer la clé :
   ```bash
   copy .env.example .env
   php artisan key:generate
   ```
4. Démarrer Apache et MySQL dans XAMPP, puis créer une base vide `sharemony` dans phpMyAdmin (interclassement `utf8mb4_unicode_ci`).
5. Créer les tables et les données de démonstration :
   ```bash
   php artisan migrate --seed
   ```
6. Lancer l'application :
   ```bash
   php artisan serve
   ```
   puis ouvrir **http://127.0.0.1:8000**

### Comptes de démonstration

Mot de passe commun : `password1234`

| Rôle | Email |
|---|---|
| Membre (avec des annonces) | `farah@sharemony.test` |
| Membre (avec des annonces) | `souraya@sharemony.test` |
| Membre | `chaimaa@sharemony.test` |
| Membre | `amal@sharemony.test` |
| Membre | `hiba@sharemony.test` |
| Membre | `studio@sharemony.test` |
| Administrateur | `admin@sharemony.test` |

> [!NOTE]
> Après le mot de passe, un **code à six chiffres** est demandé. En local, les emails ne partent pas : ils sont écrits dans `storage/logs/laravel.log`. Le code se trouve à la fin de ce fichier.

### Tâche quotidienne

Chaque nuit à 1 h, la commande `sharemony:quotidienne` termine les locations passées, refuse les demandes restées sans réponse, désactive les options premium finies, envoie les relances pour les avis et publie les avis en attente. En local, on peut la lancer à la main :

```bash
php artisan sharemony:quotidienne
```

Sur le serveur, une tâche planifiée la lance chaque jour à 01:00 :

```
cd $HOME/www/sharemony && php artisan sharemony:quotidienne
```

### Mise en ligne

En ligne (`APP_ENV=production`), `php artisan migrate --seed` ne crée que les familles d'instruments et leurs critères d'évaluation : aucun compte de démonstration. Le compte administrateur est créé avec une vraie adresse email, demandée au clavier :

```bash
php artisan sharemony:creer-admin
```

## 🧪 Tests

Créer une base vide `sharemony_test` dans phpMyAdmin, puis :

```bash
php artisan test
```

**282 tests** répartis en 32 fichiers :

| Fichier | Ce qui est vérifié |
|---|---|
| `InscriptionConnexionTest`, `DoubleAuthentificationTest` | inscription, mot de passe haché, compte désactivé, code à six chiffres (bon, mauvais, expiré, déjà utilisé, renvoyé) |
| `MotDePasseTest`, `ProfilTest`, `CreerAdminTest` | lien de réinitialisation et sa durée, modification du profil et du mot de passe, création du compte administrateur |
| `CompteUniqueTest`, `GabaritTest`, `PagesErreurTest` | un même compte publie et réserve, menu commun, pages 403 et 404 |
| `RechercheTest`, `CarteTest`, `AbonnementTest` | disponibilité sur toute la période, filtres, pagination, carte et position arrondie, alertes |
| `ObjetTest`, `PremiumTest`, `FicheTest`, `ProfilMembreTest` | publication et photos, modification, archivage, option premium, fiche annonce, profil public sans données personnelles |
| `ReservationTest`, `AnnulationTest`, `DecisionTest` | chevauchement de dates, prix, acceptation et refus, annulation, emails de décision |
| `NotificationTest`, `MessageTest`, `AvisTest`, `AvisCriteresTest` | notifications, messagerie privée, avis croisés, notes par critère |
| `EmailEnPanneTest`, `EmailsRobustesTest` | l'application continue de fonctionner quand l'envoi d'un email échoue |
| `AdminTest` | accès réservé à l'administrateur, familles, comptes, validation et retrait d'annonces, demandes premium |
| `SecuriteTest`, `CritereSeederTest` | essais limités, fichiers déguisés, HTML échappé, injection SQL, données créées en ligne |
| `TacheQuotidienneTest`, `ParcoursCompletTest` | tâche quotidienne, relances, parcours complet d'une location |
| `tests/Unit` | textes des notifications et règles des alertes |

## 📁 Organisation du code

```
app/
├── Console/Commands/    TacheQuotidienne (sharemony:quotidienne), CreerAdmin (sharemony:creer-admin)
├── Http/Controllers/    Objets, Premium, Recherche, Reservations, Avis,
│                        Messages, Notifications, Abonnements, Profil, Admin...
├── Http/Requests/       validation des formulaires
├── Http/Middleware/     VerifierRole (membre, admin)
├── Mail/                emails : code de connexion, nouvelle demande, décision...
├── Models/              Objet, Photo, Premium, DemandePremium, Reservation,
│                        Avis, Critere, Abonnement, Message...
├── Policies/            règles d'accès (réservations, avis)
└── Services/Agent.php   notifications et emails automatiques
database/
├── migrations/          création des tables
└── seeders/             familles, critères, comptes et annonces de démonstration
resources/views/         vues Blade par module
public/css, public/js    styles et scripts de chaque module
routes/web.php           routes de l'application
tests/Feature/           tests de fonctionnalités
```

## 🌿 Branches

```mermaid
flowchart LR
    F1["feature/module"] -->|"pull request"| D["develop"]
    F2["fix/sujet"] -->|"pull request"| D
    D -->|"version présentée"| M["main<br>v0.1 alpha · v0.2 bêta · v1.0 finale"]
```

- `main` : versions présentées (alpha, bêta, finale)
- `develop` : intégration du travail de l'équipe
- `feature/<module>` et `fix/<sujet>` : une branche par module ou par correction, fusionnée dans `develop` par pull request après relecture

## 👩‍💻 Équipe

| | Membre | Rôle | Modules |
|:---:|---|---|---|
| 🎼 | **Farah Bel Aali** ([@farahbelaali03](https://github.com/farahbelaali03)) | Cheffe de projet, développeuse full-stack | annonces, photos, option premium, administration, validation des annonces et des demandes premium, profil public, tâche quotidienne, revue et fusion des pull requests |
| 🗄️ | **Amal Mnahaj** ([@amalmnahaj06-cell](https://github.com/amalmnahaj06-cell)) | Back-end | base de données, comptes, double authentification, mot de passe oublié, réservations, annulation, emails |
| 🎨 | **Souraya Lazaar** ([@Lazaar200](https://github.com/Lazaar200)) | Front-end | gabarit, accueil, recherche, fiches, carte, Mon profil, affichage sur téléphone |
| 🔒 | **Chaimaa Racile** ([@sheymaa2](https://github.com/sheymaa2)) | Tests et sécurité | données de démonstration, notifications, avis et critères, relances, alertes, messagerie, sécurité, tests |

## 📷 Crédits

Photos des instruments : voir [`public/CREDITS-PHOTOS.txt`](public/CREDITS-PHOTOS.txt). Photos des maquettes : Metropolitan Museum of Art (CC0), Unsplash, et sur Wikimedia Commons : Federico Cardoner et Marcel Grieder (CC BY 2.0), Brandon Daniel (CC BY-SA 2.0), Kritzolina (CC BY-SA 4.0). Cartes : Leaflet, données © les contributeurs d'OpenStreetMap. Polices : Fraunces et Inter (licence OFL).

<p align="center"><sub>Sharemony · 2026</sub></p>

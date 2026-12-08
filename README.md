<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="docs/images/logo-sombre.png">
    <img src="docs/images/logo-clair.png" alt="Sharemony" width="360">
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
  <img src="https://img.shields.io/badge/version-0.2.0--beta-9A7B4F?style=for-the-badge" alt="Version bêta">
  <img src="https://img.shields.io/badge/Laravel-13-FF2D20?style=for-the-badge&logo=laravel&logoColor=white" alt="Laravel 13">
  <img src="https://img.shields.io/badge/PHP-8.4-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP 8.4">
  <img src="https://img.shields.io/badge/MySQL-XAMPP-4479A1?style=for-the-badge&logo=mysql&logoColor=white" alt="MySQL">
  <img src="https://img.shields.io/badge/tests-154-2E7D32?style=for-the-badge" alt="154 tests">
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
| 🎸 **Membre** | Louer **et** publier : réserver, annuler, traiter les demandes reçues, gérer ses annonces et l'option premium, échanger des messages, évaluer après la location |
| 🛡️ **Administrateur** | Gérer les familles d'instruments, activer ou désactiver un compte, retirer une annonce |
| ⚙️ **Système** | Emails et notifications automatiques, tâche quotidienne (fin des locations, demandes expirées, fin des options premium, publication des avis) |

## ✨ Fonctionnalités

| Module | Fonctionnalité | Version |
|---|---|:---:|
| Comptes | Inscription, connexion, déconnexion, un seul compte pour louer et publier | alpha |
| Comptes | **Double authentification** : un code à six chiffres est envoyé par email à chaque connexion | **bêta** |
| Recherche | Recherche par ville, dates et famille ; filtres de prix, de note et de livraison sans recharger la page | alpha |
| Recherche | **Carte des résultats** et carte de la fiche (position approximative, l'adresse n'est jamais affichée) | **bêta** |
| Annonces | Publier une annonce avec 1 à 5 photos, la modifier, l'archiver | alpha |
| Annonces | Option premium de 7, 15 ou 30 jours pour apparaître en tête | alpha |
| Annonces | Fiche détaillée d'une annonce et **profil public** du propriétaire (avis et annonces en ligne) | **bêta** |
| Réservations | Réserver, avec un prix total calculé automatiquement et aucune double réservation possible | alpha |
| Réservations | Accepter ou refuser une demande reçue | alpha |
| Réservations | **Annulation** par le client avant la date de début | **bêta** |
| Réservations | **Email de décision** au client ; téléphone du propriétaire communiqué après acceptation | **bêta** |
| Échanges | **Notifications** avec le nombre de non lues dans le menu | **bêta** |
| Échanges | **Messagerie** entre membres au sujet d'une annonce (« Poser une question ») | **bêta** |
| Échanges | **Avis croisés** après la location, publiés quand les deux ont répondu ou une semaine après la fin | **bêta** |
| Administration | **Espace administrateur** : familles d'instruments, comptes, retrait d'annonces | **bêta** |
| Système | **Tâche quotidienne** `sharemony:quotidienne` | **bêta** |
| Interface | Affichage adapté au téléphone et à la tablette, pages d'erreur en français | **bêta** |

### Prévu pour la version finale

Mise en ligne du site, mot de passe oublié, modification de son profil, alertes par famille et par ville, relances pour les avis.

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

Le diagramme de la conception : les cas en gris étaient prévus pour la bêta ou la version finale. Ceux de la bêta sont maintenant disponibles (voir le tableau des [fonctionnalités](#-fonctionnalités)).

<details>
<summary><b>Afficher le diagramme de cas d'utilisation</b> (visiteur, membre, administrateur, système)</summary>
<br>
<p align="center"><img src="docs/images/cas-utilisation.png" alt="Diagramme de cas d'utilisation" width="760"></p>
</details>

### Modèle logique des données

La bêta ajoute deux tables à ce schéma : `notification` (id_utilisateur, message, lien, lue) et `message` (id_objet, id_expediteur, id_destinataire, contenu, lu).

<p align="center"><img src="docs/images/mld.png" alt="Modèle logique des données" width="820"></p>

### Séquence « Publier une annonce »

<p align="center"><img src="docs/images/sequence-publier.png" alt="Diagramme de séquence Publier une annonce" width="900"></p>

### Séquence « Réserver un instrument »

La réservation se fait dans une transaction : l'annonce est verrouillée, puis on vérifie qu'aucune autre demande ne chevauche les dates avant d'enregistrer.

<p align="center"><img src="docs/images/sequence-reserver.png" alt="Diagramme de séquence Réserver un instrument" width="900"></p>

### Cycle de vie d'une réservation

<p align="center"><img src="docs/images/etats-reservation.png" alt="Diagramme d'états de la réservation" width="820"></p>

Les transitions marquées « prévu » sont réalisées dans la bêta : annulation par le client et tâche quotidienne (fin des locations, demandes sans réponse).

## 🛠️ Technologies

| Couche | Choix |
|---|---|
| Framework | Laravel 13, architecture MVC |
| Langage | PHP 8.4 |
| Base de données | MySQL (XAMPP), migrations et seeders Laravel |
| Vues | Blade, CSS et JavaScript sans framework (fichiers dans `public/`) |
| Carte | Leaflet et OpenStreetMap |
| Tests | PHPUnit (tests de fonctionnalités Laravel) |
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

Chaque nuit à 1 h, la commande `sharemony:quotidienne` termine les locations passées, refuse les demandes restées sans réponse, désactive les options premium finies et publie les avis en attente. En local, on peut la lancer à la main :

```bash
php artisan sharemony:quotidienne
```

Sur le serveur, une seule tâche planifiée suffit :

```
* * * * * cd /chemin/vers/sharemony && php artisan schedule:run >> /dev/null 2>&1
```

## 🧪 Tests

Créer une base vide `sharemony_test` dans phpMyAdmin, puis :

```bash
php artisan test
```

**154 tests** répartis en 20 fichiers :

| Fichier | Ce qui est vérifié |
|---|---|
| `InscriptionConnexionTest`, `DoubleAuthentificationTest` | inscription, mot de passe haché, compte désactivé, code à six chiffres (bon, mauvais, expiré, déjà utilisé, renvoyé) |
| `CompteUniqueTest`, `GabaritTest`, `PagesErreurTest` | un même compte publie et réserve, menu commun, pages 403 et 404 |
| `RechercheTest`, `CarteTest` | disponibilité sur toute la période, filtres, pagination, carte et position arrondie |
| `ObjetTest`, `PremiumTest`, `FicheTest`, `ProfilMembreTest` | publication et photos, modification, archivage, option premium, fiche annonce, profil public sans données personnelles |
| `ReservationTest`, `AnnulationTest`, `DecisionTest` | chevauchement de dates, prix, acceptation et refus, annulation, emails de décision |
| `NotificationTest`, `MessageTest`, `AvisTest` | notifications, messagerie privée, avis croisés et leur publication |
| `AdminTest` | accès réservé à l'administrateur, familles, comptes, retrait d'annonces |
| `TacheQuotidienneTest`, `ParcoursCompletTest` | tâche quotidienne et parcours complet d'une location |

## 📁 Organisation du code

```
app/
├── Console/Commands/    TacheQuotidienne (sharemony:quotidienne)
├── Http/Controllers/    Objets, Premium, Recherche, Reservations, Avis,
│                        Messages, Notifications, Membres, Admin...
├── Http/Requests/       validation des formulaires
├── Http/Middleware/     VerifierRole (membre, admin)
├── Mail/                emails : code de connexion, nouvelle demande, décision...
├── Models/              Objet, Photo, Premium, Reservation, Avis, Message...
├── Policies/            règles d'accès (réservations, avis)
└── Services/Agent.php   notifications et emails automatiques
database/
├── migrations/          création des tables
└── seeders/             familles, comptes et annonces de démonstration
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
    D -->|"version présentée"| M["main<br>v0.1 alpha · v0.2 bêta"]
```

- `main` : versions présentées (alpha, bêta, finale)
- `develop` : intégration du travail de l'équipe
- `feature/<module>` et `fix/<sujet>` : une branche par module ou par correction, fusionnée dans `develop` par pull request après relecture

## 👩‍💻 Équipe

| | Membre | Rôle | Modules |
|:---:|---|---|---|
| 🎼 | **Farah Bel Aali** ([@farahbelaali03](https://github.com/farahbelaali03)) | Cheffe de projet, développeuse full-stack | annonces, photos, option premium, administration, profil public, tâche quotidienne, revue et fusion des pull requests |
| 🗄️ | **Amal Mnahaj** ([@amalmnahaj06-cell](https://github.com/amalmnahaj06-cell)) | Back-end | base de données, comptes, double authentification, réservations, annulation, emails de décision |
| 🎨 | **Souraya Lazaar** ([@Lazaar200](https://github.com/Lazaar200)) | Front-end | gabarit, accueil, recherche, fiches, carte, affichage sur téléphone |
| 🔒 | **Chaimaa Racile** ([@sheymaa2](https://github.com/sheymaa2)) | Tests et sécurité | données de démonstration, notifications, avis, messagerie, sécurité, tests |

## 📷 Crédits

Photos des instruments : voir [`public/CREDITS-PHOTOS.txt`](public/CREDITS-PHOTOS.txt). Photos des maquettes : Metropolitan Museum of Art (CC0), Unsplash, et sur Wikimedia Commons : Federico Cardoner et Marcel Grieder (CC BY 2.0), Brandon Daniel (CC BY-SA 2.0), Kritzolina (CC BY-SA 4.0). Cartes : Leaflet, données © les contributeurs d'OpenStreetMap. Polices : Fraunces et Inter (licence OFL).

<p align="center"><sub>Sharemony · 2026</sub></p>

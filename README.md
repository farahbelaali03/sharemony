# Sharemony

Application web de location d'objets entre particuliers.
Projet « Programmation Web Avancée », ENSA Tétouan, Pr. M. Al Achhab.

## Équipe

| Membre | GitHub | Rôle | Modules |
| --- | --- | --- | --- |
| Farah | @farahbelaali03 | Cheffe de projet | annonces, espace partenaire, premium ; relit et fusionne les pull requests |
| Amal | @amalmnahaj06-cell | Back-end | socle MVC, base de données, comptes, 2FA, réservations, emails |
| Souraya | @Lazaar200 | Front-end | gabarit, accueil, recherche, carte |
| Chaimaa | @sheymaa2 | Tests et sécurité | données de test, messagerie, avis, notifications, cron |

## Outils (imposés par l'énoncé)

| Besoin | Outil |
| --- | --- |
| Code | GitHub (ce dépôt) |
| Tâches | Trello |
| Communication | Slack |
| Maquettes | Balsamiq Mockups |

## Les branches

On suit le modèle utilisé en entreprise (Git Flow simplifié) : **personne ne pousse directement sur `main` ni sur `develop`**. Tout passe par une branche de travail puis une pull request.

```
main ──────────────●────────────────────●──────────►  versions remises au prof (alpha, beta, finale)
                   ▲                    ▲
develop ──●────●───┴──●─────●───────────┴──────────►  intégration : le travail de toute l'équipe
          ▲    ▲      ▲     ▲
feature/… ┘    ┘      ┘     ┘                         une branche par module, une personne
```

| Branche | Rôle | Qui y écrit |
| --- | --- | --- |
| `main` | version stable, celle qu'on remet au prof ; jamais de push direct | Farah, par pull request depuis `develop` avant chaque remise |
| `develop` | branche d'intégration, point de départ de toutes les branches de travail | tout le monde, uniquement par pull request |
| `feature/<module>` | le travail d'une personne sur un module | sa responsable |
| `fix/<sujet>` | correction d'un bug signalé dans #bugs | la responsable du module |
| `docs/conception` | diagrammes UML et exports des maquettes Balsamiq | toute l'équipe (chacune ses fichiers) |

### Branches de l'alpha

| Branche | Responsable | Contenu |
| --- | --- | --- |
| `feature/socle-mvc` | Amal | framework du prof adapté : `index.php`, `.htaccess`, `Models/Model.php`, `Controllers/Controller.php`, `config/config.example.php` |
| `feature/base-de-donnees` | Amal | `sql/schema.sql` |
| `feature/comptes` | Amal | inscription, connexion, déconnexion, jeton CSRF |
| `feature/reservations` | Amal | réserver, accepter, refuser |
| `feature/gabarit` | Souraya | `Views/layout/`, `public/css/style.css`, menu selon le rôle |
| `feature/recherche` | Souraya | accueil, recherche ville + dates + catégorie, liste, fiche annonce |
| `feature/annonces` | Farah | ajouter, modifier, archiver une annonce, photos, « Mes annonces » |
| `feature/donnees-test` | Chaimaa | `sql/donnees_test.sql`, plan de tests, checklist sécurité |
| `feature/messagerie` | Chaimaa | messagerie client ↔ partenaire |

Les branches de la beta (`feature/premium`, `feature/2fa`, `feature/carte`, `feature/avis`, `feature/notifications`, `feature/cron`) seront créées après l'alpha, depuis `develop`.

## Comment travailler

### Une seule fois

```bash
cd C:\xampp\htdocs
git clone https://github.com/farahbelaali03/sharemony.git
cd sharemony
```

### Chaque fois que tu commences une tâche

```bash
git checkout develop
git pull origin develop                 # récupérer le travail des autres
git checkout feature/annonces           # ta branche (ou: git checkout -b feature/nouveau-module)
git merge develop                       # mettre ta branche à jour
```

### Pendant que tu codes

```bash
git add .
git commit -m "feat: formulaire d'ajout d'annonce"
git push origin feature/annonces
```

Fais des petits commits souvent (au moins un par jour de travail).

### Quand la tâche est finie

1. Sur GitHub : **Compare & pull request**, base **`develop`** (jamais `main`).
2. Titre = le nom de la carte Trello ; dans la description : ce qui a été fait, comment le tester, le lien de la carte.
3. Déplace la carte Trello dans **En revue** et préviens dans #dev sur Slack.
4. Farah (ou une autre membre) relit, puis fusionne. On ne fusionne jamais sa propre pull request.
5. Après la fusion, la carte passe dans **Terminé**.

### En cas de conflit

`git merge develop` sur ta branche, ouvre les fichiers marqués `<<<<<<<`, garde le bon code, puis `git add`, `git commit`, `git push`. Si le fichier n'est pas le tien, demande à sa responsable dans #dev avant de toucher.

## Conventions

| Quoi | Règle | Exemple |
| --- | --- | --- |
| Commits | `type: ce que ça fait`, en français ; types : `feat`, `fix`, `docs`, `style`, `refactor`, `test`, `chore` | `fix: prix total faux sur une seule journée` |
| Fichiers | chacune ne modifie que les fichiers de son module ; `index.php`, `Model.php`, `Controller.php` et `schema.sql` passent par Amal | |
| Classes | PascalCase, une classe par fichier, même nom que le fichier | `Reservation.php` → `class Reservation` |
| Méthodes et variables | camelCase, verbes en français | `trouverParVille()`, `$dateDebut` |
| Tables et colonnes | minuscules, singulier, `snake_case` | `reservation`, `date_debut` |
| Termes | uniquement ceux de l'énoncé : Objet, Catégorie, Annonce, Client, Partenaire, Agent, Administrateur | |
| Sécurité | requêtes préparées PDO, `htmlspecialchars` à l'affichage, `password_hash`, jeton CSRF sur chaque formulaire | |
| Secrets | jamais de mot de passe ni de `config/config.php` dans un commit | |

## Structure prévue du projet

```
index.php            routeur (Amal)
.htaccess
config/              config.example.php (modèle) ; config.php reste sur ton PC
Controllers/         un contrôleur par module
Models/              une classe par table
Views/               une vue par écran ; Views/layout/ = en-tête et pied communs
public/              css/, js/, uploads/ (photos, jamais sur GitHub)
sql/                 schema.sql, donnees_test.sql
docs/                conception/ (UML), maquettes/ (Balsamiq), tests/
```

## Installer en local (XAMPP)

1. Cloner le dépôt dans `C:\xampp\htdocs\`
2. Créer la base `sharemony` dans phpMyAdmin
3. Importer `sql/schema.sql` puis `sql/donnees_test.sql`
4. Copier `config/config.example.php` en `config/config.php` et le remplir
5. Ouvrir http://localhost/sharemony/

## Dates

| Jalon | Date |
| --- | --- |
| Diagrammes et maquettes | mardi 1er décembre 2026 |
| Alpha | vendredi 4 décembre 2026 |
| Beta | vendredi 11 décembre 2026 |
| Version finale, rapport, lien d'hébergement | mercredi 16 décembre 2026 |
| Présentation | vendredi 18 décembre 2026 |

# Sharemony

Sharemony est une application web de location d'instruments de musique entre particuliers. Chaque membre peut publier ses instruments et louer ceux des autres : il recherche par ville et par dates, puis envoie une demande de réservation.

**Version actuelle :** alpha (v0.1.3-alpha)

## Technologies

| Élément | Choix |
|---|---|
| Framework | Laravel 13, architecture MVC |
| Langage | PHP 8.4 |
| Base de données | MySQL (XAMPP) |
| Vues | Blade, CSS et JavaScript sans framework |
| Tests | PHPUnit (tests Feature) |

## Fonctionnalités de la version alpha

- Inscription, connexion et déconnexion : un seul compte pour louer et publier
- Un membre ne peut pas réserver sa propre annonce
- « Mes annonces » : modification et archivage
- Option premium d'une annonce (7, 15 ou 30 jours)
- Recherche par ville, dates, catégorie, prix et note, avec pagination
- Fiche d'une annonce
- Réservation d'un objet, puis acceptation ou refus par le partenaire
- Fiche du client (surnom, note, avis, objets loués) depuis les demandes reçues
- Pages d'erreur en français (403, 404, 419, 429, 500)

## Prérequis

- PHP 8.4
- Composer
- XAMPP (Apache et MySQL)
- Git

## Installation

```bash
git clone https://github.com/farahbelaali03/sharemony.git
cd sharemony
composer install
copy .env.example .env
php artisan key:generate
```

Démarrer Apache et MySQL dans XAMPP, puis créer une base vide `sharemony` dans phpMyAdmin (interclassement `utf8mb4_unicode_ci`).

```bash
php artisan migrate --seed
php artisan serve
```

L'application est alors disponible sur http://127.0.0.1:8000

## Comptes de démonstration

Mot de passe pour tous les comptes : `password1234`

| Rôle | Email |
|---|---|
| Membre (annonces et réservations) | farah@sharemony.test |
| Membre (annonces et réservations) | souraya@sharemony.test |
| Membre (annonces et réservations) | chaimaa@sharemony.test |
| Membre (annonces et réservations) | amal@sharemony.test |
| Administrateur | admin@sharemony.test |

## Tests

Créer une base vide `sharemony_test` dans phpMyAdmin, puis :

```bash
php artisan test
```

## Structure du projet

```
app/
  Http/Controllers/   Contrôleurs (Objets, Premium, Photos, Réservations…)
  Http/Requests/      Validation des formulaires
  Models/             Modèles Eloquent
database/
  migrations/         Création des tables
  seeders/            Données de démonstration
public/
  css/  js/  images/  Fichiers statiques
resources/views/      Vues Blade
routes/web.php        Routes de l'application
tests/Feature/        Tests fonctionnels
```

## Organisation du dépôt

- `main` : versions livrées (alpha, bêta, finale)
- `develop` : branche d'intégration
- `feature/<module>` : une branche par module, fusionnée dans `develop` par pull request

## Équipe

- Farah Bel Aali : cheffe de projet, annonces et premium
- Amal Mnahaj : comptes et réservations
- Souraya Lazaar : gabarit, recherche et fiches
- Chaimaa Racile : données de test, sécurité et tests
# Contrôle de sécurité de Sharemony

| | |
|---|---|
| **Application** | Sharemony, location d'instruments de musique entre particuliers |
| **Version contrôlée** | Version finale |
| **Adresse** | https://sharemony.alwaysdata.net |
| **Date** | 16 décembre 2026 |
| **Responsable** | Chaimaa RACILE (tests et sécurité) |

## Résultat

- Les 13 points de contrôle sont conformes.
- `php artisan test` : **282 tests au vert** (993 vérifications, aucun échec).
- Une limite est connue : des bibliothèques sont à mettre à jour (voir [Limite connue](#limite-connue)).
- Depuis ce contrôle, le paiement en ligne (mode test) a été ajouté : voir la [section 5](#5-le-paiement-en-ligne-ajouté-après-le-contrôle-du-16-décembre), vérifiée par des tests automatiques.

## Comment les points ont été vérifiés

| Moyen | Ce que cela veut dire |
|---|---|
| **En ligne, 16/12** | Vérifié sur la version finale, sur le site public |
| **En ligne, 09/12** | Vérifié à la main sur le site public, en version bêta v0.2.0 |
| **Test automatique** | Le comportement est rejoué par `php artisan test` sur le code de la version finale |

## 1. Le serveur

| # | Le risque | La protection constatée | Vérifié |
|---|---|---|---|
| 1 | Un message d'erreur montre le code ou la configuration | Une erreur affiche une page Sharemony (404 « Fausse note. », 405 « Hors tempo. ») sans aucune trace du code | En ligne, 16/12 ; test automatique |
| 2 | Quelqu'un télécharge le fichier des mots de passe | `.env`, `.git`, `composer.json`, `vendor` et les journaux ne sont pas accessibles (400 ou 404) | En ligne, 16/12 |
| 3 | Un tiers lit les échanges ou vole la session | `http` redirige vers `https` ; cookie de session `Secure`, `HttpOnly` et `SameSite` | En ligne, 16/12 |
| | Le site est piégé dans une autre page ou un fichier est mal interprété | En-têtes `Strict-Transport-Security`, `X-Frame-Options`, `X-Content-Type-Options` et `Referrer-Policy` | En ligne, 16/12 |

## 2. La connexion et les formulaires

| # | Le risque | La protection constatée | Vérifié |
|---|---|---|---|
| 4 | Un autre site envoie un formulaire à la place du membre (CSRF) | Un formulaire sans jeton est refusé (419, « Page expirée ») | En ligne, 09/12 |
| 5 | Quelqu'un essaie des mots de passe ou des codes à la chaîne | 5 essais de connexion par minute et par email ; le code à 6 chiffres est bloqué après 5 essais | En ligne, 09/12 ; test automatique |
| 11 | Un compte désactivé continue d'entrer | La connexion est refusée et aucun code n'est envoyé | En ligne, 09/12 ; test automatique |

## 3. Les droits d'accès

| # | Le risque | La protection constatée | Vérifié |
|---|---|---|---|
| 6 | Un membre ouvre ou modifie ce qui appartient à un autre | Réservation, message, notification, annonce, fiche client et avis d'autrui : refusés (403) | En ligne, 09/12 ; test automatique |
| 7 | Un membre entre dans l'administration | `/Admin` répond 403 à un membre et renvoie un visiteur vers la connexion | Visiteur : en ligne, 16/12 ; membre : test automatique |
| 13 | Une annonce retirée par l'administration reste visible ou revient en ligne sans contrôle | Une annonce retirée répond 404 ; son propriétaire ne peut pas la republier ; seul l'administrateur la remet en ligne (un membre reçoit 403) | Test automatique |

## 4. Ce que les utilisateurs envoient

| # | Le risque | La protection constatée | Vérifié |
|---|---|---|---|
| 8 | Un programme est envoyé à la place d'une photo | Le contenu du fichier est lu : un `.php` renommé en `.jpg` est refusé, comme une photo de plus de 2 Mo | En ligne, 09/12 ; test automatique |
| 9 | Du code est glissé dans une annonce, un message ou un avis (XSS) | `<script>` s'affiche comme du texte et ne s'exécute pas | En ligne, 09/12 ; test automatique |
| 10 | La recherche est détournée pour lire la base (injection SQL) | `' OR 1=1 --` ne donne aucun résultat en plus ; les valeurs invalides sont refusées (422) | En ligne, 16/12 ; test automatique |
| 12 | Les photos sont lues directement sur le disque | `storage` n'est pas accessible (403 ou 404) ; les photos passent par `/Photos/{id}` | En ligne, 16/12 ; test automatique |

## 5. Le paiement en ligne (ajouté après le contrôle du 16 décembre)

Le paiement par carte (Stripe) a été ajouté après le contrôle ci-dessus. Il fonctionne **en mode test seulement** : aucun argent réel ne circule. Ces points sont vérifiés par des tests automatiques (`PaiementTest`) ; ils n'ont pas encore été contrôlés à la main sur le site public.

| Le risque | La protection constatée | Vérifié |
|---|---|---|
| Les données de la carte passent par notre site | Le membre saisit sa carte sur la page de Stripe, jamais sur Sharemony | Conception de l'application |
| Quelqu'un envoie un faux message de « paiement réussi » au site | Le message de Stripe (webhook) n'est accepté que si sa signature est valide ; sinon erreur 400. Seule cette adresse est dispensée du jeton CSRF, car Stripe n'a pas notre jeton | Test automatique |
| Le membre modifie le prix à payer | Le montant est calculé par le serveur à partir de la réservation, jamais envoyé par le navigateur | Test automatique |
| Une vraie carte bancaire est débitée par erreur | Une clé Stripe qui n'est pas une clé de test est refusée par l'application | Test automatique |
| Un membre paie la location d'un autre, ou avant l'accord du propriétaire | Seul le client paie, et seulement une location acceptée (`ReservationPolicy::payer`) ; sinon 403 | Test automatique |
| Un membre valide le retour de paiement d'un autre | Le retour est limité à son propriétaire, et le paiement est confirmé auprès de Stripe | Test automatique |
| Un paiement est compté ou remboursé deux fois | Le retour et le webhook n'activent qu'une fois ; le remboursement utilise une clé d'idempotence | Test automatique |
| Un membre lit les paiements de l'administration | La page « Paiements » répond 403 à un membre | Test automatique |
| Stripe est en panne | La page ne plante pas et affiche un message | Test automatique |

## Corrections faites pendant le contrôle

- **Page d'erreur 405 et 413** : elles affichaient la page anglaise par défaut. Elles ont maintenant la présentation de Sharemony.
- **En-têtes de sécurité** : ajoutés dans `public/.htaccess` avant la version finale.

## Tâche automatique

La tâche quotidienne de 01:00 a tourné le 16 décembre sur le serveur : code de sortie 0, les cinq étapes affichées (locations, demandes, premium, relances, avis).

## Limite connue

Des alertes de sécurité ont été publiées récemment sur des bibliothèques utilisées par l'application (composants Laravel et Symfony, commande `composer audit`). La mise à jour n'a pas été faite avant le rendu, car elle demande des tests et un redéploiement.

**Première action à mener ensuite :** mettre à jour sur une branche, lancer les tests, vérifier le site, puis redéployer.

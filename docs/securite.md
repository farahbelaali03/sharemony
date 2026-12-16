# Contrôle de sécurité de Sharemony

Contrôle fait le 9 décembre 2026 par Chaimaa sur le site en ligne **https://sharemony.alwaysdata.net** (version bêta v0.2.0), puis vérifié par les tests automatiques (`php artisan test`, 188 tests au vert).
À refaire sur la version finale v1.0.0 après la mise en ligne du 16 décembre.

Légende : ✅ conforme · 🔧 corrigé pendant le contrôle

| # | Point contrôlé | Comment | Résultat | Test automatique |
|---|---|---|---|---|
| 1 | `APP_DEBUG=false` : une erreur affiche une page Sharemony, jamais le code | Adresse inconnue, méthode refusée (DELETE sur `/Recherche`), adresse `/_ignition/health-check` | ✅ 404 « Fausse note. », aucune trace de code. 🔧 La 405 affichait une page anglaise sans le gabarit : ajout de `errors/4xx.blade.php` | `PagesErreurTest`, `SecuriteTest::test_une_methode_refusee_affiche_la_page_d_erreur_de_sharemony` |
| 2 | `.env` inaccessible (le site pointe sur `public`) | `/.env`, `/../.env`, `/%2e%2e/.env`, `/.git/config`, `/composer.json`, `/storage/logs/laravel.log` | ✅ 404 partout | — (configuration du serveur) |
| 3 | HTTPS partout, cookie de session `Secure` et `HttpOnly` | `http://` puis en-têtes `Set-Cookie` | ✅ `http` redirige en 301 vers `https` ; `sharemony-session` : `secure; httponly; samesite=lax` ; `XSRF-TOKEN` : `secure` (lisible par JavaScript, c'est voulu) | — (configuration du serveur) |
| 4 | Formulaire sans jeton CSRF → 419 | POST sur `/Utilisateurs/connexion` sans `_token` | ✅ 419, page « Page expirée » de Sharemony | `ParcoursCompletTest::test_pages_d_erreur_en_francais` |
| 5 | Connexion : 5 essais par minute ; code 2FA : 5 essais puis 429 | 6 mauvais mots de passe d'affilée ; 6 mauvais codes | ✅ Au 6e essai : « Trop de tentatives de connexion. Réessayez dans une minute. » (redirection avec message plutôt qu'une page 429, pour rester sur le formulaire) ; code : 429 au 6e essai | `SecuriteTest::test_la_connexion_est_bloquee_apres_cinq_essais`, `SecuriteTest::test_le_code_a_six_chiffres_est_bloque_apres_cinq_essais` |
| 6 | Pages d'une autre personne → 403 | Réservation, message, notification, modifier une annonce, fiche client, avis | ✅ 403 | `AnnulationTest`, `DecisionTest`, `MessageTest`, `NotificationTest`, `ObjetTest`, `FicheTest`, `AvisTest` |
| 7 | Pages admin avec un compte membre → 403 | `/Admin`, `/Admin/categories` | ✅ 403 | `AdminTest` |
| 8 | Photo : un `.php` renommé en `.jpg` refusé ; plus de 2 Mo refusé | Envoi d'un fichier PHP nommé `photo.jpg`, d'une image de 3 Mo, d'un GIF | ✅ Refusés : le type est lu dans le contenu du fichier (`image`, `mimes:jpg,jpeg,png,webp`, `max:2048`) | `SecuriteTest::test_un_fichier_php_deguise_en_photo_est_refuse`, `ObjetTest` |
| 9 | `<script>alert(1)</script>` dans une annonce, un message, un avis → affiché comme texte | Titre, description, message, commentaire d'avis | ✅ Échappé par Blade `{{ }}` ; dans la messagerie automatique, le texte est ajouté avec `textContent` | `SecuriteTest::test_le_html_d_une_annonce_et_d_un_avis_est_affiche_comme_du_texte`, `MessageTest`, `CarteTest` |
| 10 | Recherche avec `' OR 1=1 --` → aucun effet | Champ ville, catégorie et tri sur le site en ligne | ✅ Aucun résultat en plus, aucune erreur SQL ; catégorie et tri invalides refusés par la validation | `SecuriteTest::test_une_injection_sql_dans_la_recherche_n_a_aucun_effet` |
| 11 | Un compte désactivé ne peut plus se connecter | Connexion avec un compte `actif = 0` | ✅ Connexion refusée, aucun code envoyé | `InscriptionConnexionTest`, `AdminTest`, `DoubleAuthentificationTest` |
| 12 | Photos inaccessibles par une adresse directe dans `storage` | `/storage/...`, `/storage/app/private/photos` | ✅ 403 ou 404 ; les photos sont dans `storage/app/private` et passent par `/Photos/{id}` | `SecuriteTest::test_les_photos_ne_sont_pas_dans_le_dossier_public` |

## Correction faite

- **Page d'erreur 4xx** : les erreurs rares (405 méthode refusée, 413 fichier trop gros…) affichaient la page anglaise par défaut, sans le gabarit de Sharemony. Ajout de `resources/views/errors/4xx.blade.php` (même présentation que les pages 403, 404, 419, 429 et 500), avec un test.

## À refaire après la mise en ligne de la v1.0.0 (16 décembre)

- Refaire les points 1 à 5, 10 et 12 sur le site en ligne, et vérifier que la page 405 affiche bien « Hors tempo. ».
- Vérifier que la tâche planifiée de 01:00 tourne (journal de la tâche dans alwaysdata).
- Changer les mots de passe partagés pendant le projet (base MySQL, compte alwaysdata, mot de passe d'application Gmail) après la soutenance.

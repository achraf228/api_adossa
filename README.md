# ADOSSA-GADAO — Backend (Laravel 12 · MySQL · Sanctum)

API REST de la plateforme culturelle ADOSSA-GADAO (fête traditionnelle du peuple Tem / Kotokoli, préfecture de Tchaoudjo, Togo) :
éditions et programmes, contenus culturels, candidatures Tem Aliya Kozoh, médias et archives, communiqués, communauté,
souvenirs modérés, newsletter, messages, paramètres et administration. **Aucun frontend** n'est inclus : le projet React est indépendant.

> ## ⚠️ État de vérification — à lire en premier
> Ce code a été écrit dans un environnement où **Packagist était inaccessible** : Laravel n'a donc **jamais été exécuté** avec ce code.
> Ce qui a été vérifié : syntaxe PHP de tous les fichiers (`php -l`), cohérence des 112 routes avec les contrôleurs et les
> noms de routes, et conformité des API Laravel/Sanctum utilisées avec les sources officielles 12.x / 4.x.
> **Ce qui n'a pas été vérifié** : migrations sur MySQL, exécution des tests, comportement réel des endpoints.
> Exécutez `php artisan test` dès l'installation et signalez toute erreur : les tests écrits couvrent l'essentiel de la spécification.

## Sommaire
1. [Prérequis](#1-prérequis) · 2. [Installation](#2-installation) · 3. [Configuration](#3-configuration) · 4. [Base de données](#4-base-de-données)
5. [Lancer et tester](#5-lancer-et-tester) · 6. [Rôles et permissions](#6-rôles-et-permissions) · 7. [Règles métier](#7-règles-métier)
8. [Fichiers](#8-gestion-des-fichiers) · 9. [Authentification](#9-authentification) · 10. [Routes](#10-routes-api) · 11. [Exemples](#11-exemples)
12. [Sécurité](#12-sécurité) · 13. [Production](#13-mise-en-production) · 14. [Reste à faire](#14-reste-à-faire-et-décisions-ouvertes)

## 1. Prérequis
- **PHP 8.2+** avec extensions : `pdo_mysql`, `mbstring`, `openssl`, `fileinfo` (détection du vrai type des fichiers), `gd` (nettoyage EXIF + miniatures), `xml`, `ctype`, `tokenizer`, `curl`, `zip`.
- **Composer 2**, **MySQL 8** (ou MariaDB 10.6+).
- Tests : `pdo_sqlite` (base en mémoire).
- Windows : [Laragon](https://laragon.org) ou XAMPP fournissent PHP + MySQL ; Composer à installer séparément.

## 2. Installation
Ce dossier contient **les fichiers du projet ADOSSA-GADAO** (modèles, contrôleurs, migrations, tests…), pas le squelette Laravel
(non téléchargeable depuis l'environnement de développement). Deux façons de l'installer :

**A. Script (Linux / macOS / WSL / Git Bash)**
```bash
bash setup.sh ../adossa-gadao-api      # crée Laravel 12 + Sanctum puis applique ces fichiers
```

**B. Manuel (Windows PowerShell ou tout système)**
```bash
composer create-project laravel/laravel:^12.0 adossa-gadao-api
cd adossa-gadao-api
php artisan install:api --without-migration-prompt --no-interaction     # installe Sanctum + routes/api.php
# Copier PAR-DESSUS le projet les dossiers de ce zip : app, bootstrap, config, database, lang, resources, routes, tests, docs
# + README.md et .env.example (accepter l'écrasement)
copy .env.example .env      # (Linux/macOS : cp)
php artisan key:generate
```

## 3. Configuration
Éditez `.env` (rien de secret n'est dans le code) :

| Variable | Rôle |
|---|---|
| `DB_*` | Connexion MySQL (`adossa_gadao`, identifiants **à adapter**) |
| `FRONTEND_URL` | Origine du frontend React (CORS, liens d'e-mails ; défaut `https://adossagadao.vercel.app`) |
| `API_TOKEN_TTL_DAYS` | Durée de vie des jetons (défaut 7) |
| `ADOSSA_STORAGE_DISK` | Disque des fichiers (`local` = privé ; `s3` plus tard pour les vidéos) |
| `ADOSSA_MAIL_ENABLED` | `false` par défaut : tant que l'e-mail n'est pas configuré, l'API **refuse honnêtement** (503) les réponses aux messages et la réinitialisation de mot de passe, et n'annonce pas d'e-mail envoyé. Mettre `true` **avec** un `MAIL_MAILER` réel (smtp…) — ou `log` pour tester en local (liens dans `storage/logs`). |
| `SEED_DEMO_PASSWORD` | Mot de passe des comptes de démonstration (jamais en production) |

PHP (`php.ini`) : pour les vidéos, relever `upload_max_filesize` et `post_max_size` (≥ 100M ; limite applicative : `config/adossa.php`).
Le fichier `public/.user.ini` fixe ces limites (100 Mo / 110 Mo) quand PHP tourne en FPM ou CGI. Le serveur intégré (`php artisan serve`) l'ignore et garde les valeurs par défaut de PHP, soit 2 Mo : au-delà, l'API répond 422 « L'envoi du fichier a échoué ». En local, lancez `php -d upload_max_filesize=100M -d post_max_size=110M -S 127.0.0.1:8000 -t public` ou fixez ces valeurs dans votre `php.ini`. Si l'hébergeur place un proxy devant PHP (nginx, par exemple), sa propre limite de corps de requête (`client_max_body_size`) doit aussi être relevée.

## 4. Base de données
```sql
CREATE DATABASE adossa_gadao CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```
```bash
php artisan migrate                # crée les tables
php artisan migrate --seed         # + paramètres de base et, hors production, données de DÉMONSTRATION
```
Comptes de démonstration (`SEED_DEMO_PASSWORD`, défaut `Demo-Password-1`) : `admin@adossa-gadao.test`, `editeur@adossa-gadao.test`,
`membre1@adossa-gadao.test`… Tout contenu de démo est préfixé **[DÉMO]**. L'édition 2027 reprend les dates, le thème et le programme
fournis dans le cahier des charges ; **aucun texte historique** n'est inventé. `DemoSeeder` refuse de s'exécuter en production.

Schéma (17 tables) : `users`, `personal_access_tokens`, `password_reset_tokens`, `editions` → `program_days` → `program_events`,
`cultural_contents`, `candidates`, `media`, `announcements`, `discussions`, `discussion_replies`, `reports`, `memories`,
`newsletter_subscribers`, `contact_messages`, `contact_message_replies`, `site_settings`. Clés étrangères et index sur tous les statuts/filtres.

## 5. Lancer et tester
```bash
php artisan serve                  # http://localhost:8000  — API : /api/v1  — santé : GET /api/v1/health
php artisan test                   # ~85 tests de fonctionnalités (SQLite en mémoire, fichiers factices)
```
Documentation OpenAPI : `docs/openapi.yaml` (importable dans Swagger UI / Postman / Insomnia). Intégration React : `docs/frontend-integration.md`.

## 6. Rôles et permissions
| Action | Visiteur | member | editor | admin |
|---|:-:|:-:|:-:|:-:|
| Lire contenus publiés, éditions, archives, discussions | ✅ | ✅ | ✅ | ✅ |
| Candidature, newsletter, contact (formulaires limités en débit) | ✅ | ✅ | ✅ | ✅ |
| Discussions, réponses, signalements, souvenirs | — | ✅ (les siens) | ✅ | ✅ |
| Contenus culturels, médias, communiqués (créer/modifier/publier) | — | — | ✅ | ✅ |
| Supprimer contenus / médias | — | — | les siens | tout |
| Supprimer un communiqué | — | — | — | ✅ |
| Modérer discussions, réponses, souvenirs, signalements | — | — | ✅ | ✅ |
| Éditions et programmes, candidatures, messages, newsletter, paramètres, utilisateurs, tableau de bord | — | — | — | ✅ |

`role` et `status` **ne sont jamais modifiables via l'API publique ou le profil** : seuls les administrateurs changent un rôle/statut
(`PUT /admin/users/{id}`), jamais le leur, et les jetons de l'utilisateur modifié sont alors révoqués. Un compte `inactive`/`suspended` est bloqué (403).

## 7. Règles métier
- **Édition en cours** : (1) l'édition publiée désignée par le paramètre `current_edition_id`, sinon (2) l'édition publiée la plus proche dont la fin n'est pas passée, sinon (3) la dernière publiée (par année).
- **Publication d'une édition** : exige dates de début et de fin. **Suppression** : uniquement un brouillon sans candidature/média/communiqué ; sinon 409 → archiver. Aucune suppression automatique.
- **Programme** : journées synchronisées avec l'édition (`program_days` dans le corps ; l'ordre du tableau = position) ; activités via `/admin/program-days/{id}/events`.
- **Candidatures** : rattachées à l'édition en cours ; **aucune règle d'éligibilité n'est imposée** (à définir par le comité). Ouverture pilotable par les paramètres `tem_aliya_kozoh_registrations_open` et `tem_aliya_kozoh_registration_deadline` (vides = ouvert). Code de suivi (ULID) remis à la candidate. Photos **privées** ; la galerie publique n'affiche que les candidates **validées ET consentantes**, avec nom + photo seulement.
- **Souvenirs** : créés `pending`, publics uniquement après approbation ; leurs photos restent hors des archives.
- **Discussions** : publication immédiate (modération a posteriori + signalements). L'auteur modifie les siennes et ne peut supprimer sa discussion que si personne d'autre n'y a répondu ; la modération peut masquer/supprimer.
- **Newsletter** : double confirmation (`pending` → `subscribed`), consentement horodaté, désinscription par jeton privé, export CSV des abonnés confirmés.
- **Textes** : tout texte saisi est nettoyé des balises HTML ; `content` des contenus culturels = texte brut/Markdown.
- **Paramètres** : registre fermé de clés (`config/adossa.php`), valeurs vides tant que le comité n'a rien renseigné. `GET /settings/public` n'expose que les clés publiques.

## 8. Gestion des fichiers
- Tout est stocké sur le disque **privé** (`storage/app/private`) sous des noms UUID ; aucune URL de stockage n'est publique. Les `*_url` des réponses sont des **endpoints de l'API** qui contrôlent le statut/les droits.
- Le type est détecté sur le **contenu** (finfo), pas sur l'extension : images JPG/PNG/WEBP (5 Mo), PDF (10 Mo), vidéos MP4/WEBM (100 Mo). Exécutables, HTML, PHP déguisés → 422.
- Images ré-encodées (métadonnées EXIF/GPS supprimées) ; miniatures automatiques. Remplacement/suppression d'un enregistrement ⇒ ancien fichier supprimé.
- Fichiers privés : photos de candidates (admin ; ou publiques si validée + consentement), brouillons.
- Vidéos volumineuses : changer `ADOSSA_STORAGE_DISK` (ex. `s3`) sans toucher au code métier.
- Modifier avec un fichier : `POST` + champ `_method=PUT` (PHP ne lit pas les `PUT` multipart).

## 9. Authentification
Sanctum, **jetons Bearer** : `POST /auth/register|login` → `data.token` ; header `Authorization: Bearer <jeton>`. Expiration configurable,
`POST /auth/logout` révoque le jeton, le changement de mot de passe ferme les autres sessions, la réinitialisation les ferme toutes.
Le mode cookie SPA (plus sûr si front et API partagent un domaine parent) est décrit dans `docs/frontend-integration.md`.

## 10. Routes API
Préfixe `/api/v1`. Liste exhaustive et schémas : `docs/openapi.yaml`.

| Groupe | Principaux endpoints |
|---|---|
| Auth | `POST auth/register`, `auth/login`, `auth/logout`, `GET auth/me`, `PUT auth/profile`, `auth/password`, `POST auth/forgot-password`, `auth/reset-password` |
| Éditions | `GET editions`, `editions/current`, `editions/{id}`, `editions/{id}/program`, `editions/{id}/poster` |
| Culture | `GET cultural-contents`, `cultural-contents/{slug}`, `…/{slug}/cover` |
| Candidatures | `POST candidates`, `GET candidates`, `candidates/{code}/status`, `candidates/{id}/photo` |
| Médias / archives | `GET media`, `media/{id}`, `media/{id}/file`, `media/{id}/thumbnail`, `archives`, `archives/years` |
| Communiqués | `GET announcements`, `announcements/{id}`, `announcements/{id}/download` |
| Communauté | `GET discussions`, `discussions/{id}`, `…/replies` ; (connecté) `POST discussions`, `PUT/DELETE discussions/{id}`, `POST …/replies`, `…/report` |
| Souvenirs | `GET memories` ; (connecté) `POST memories`, `GET memories/mine` |
| Newsletter / contact | `POST newsletter/subscribe\|confirm\|unsubscribe`, `POST contact` |
| Paramètres | `GET settings/public` |
| Admin (éditorial) | `…/admin/cultural-contents`, `media`, `announcements`, `memories`, `discussions`, `reports` |
| Admin (admin seul) | `…/admin/dashboard`, `editions`, `program-days/{id}/events`, `candidates` (+`export`), `newsletter` (+`export`), `messages`, `settings`, `users` |

Pagination standard : `?page=&per_page=` (max 50) → `meta.{current_page,per_page,total,last_page,from,to}`.

## 11. Exemples
```bash
# Inscription
curl -X POST http://localhost:8000/api/v1/auth/register -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"name":"Ama Test","email":"ama@exemple.com","password":"Motdepasse1","password_confirmation":"Motdepasse1"}'
# Édition en cours
curl http://localhost:8000/api/v1/editions/current -H "Accept: application/json"
# Candidature (multipart)
curl -X POST http://localhost:8000/api/v1/candidates -H "Accept: application/json" \
  -F full_name="Ama Kossi" -F birth_date=2005-03-12 -F city=Sokodé -F phone="+228 90 00 00 01" -F photo=@photo.jpg -F public_display_consent=1
# Tableau de bord (administrateur)
curl http://localhost:8000/api/v1/admin/dashboard -H "Accept: application/json" -H "Authorization: Bearer <jeton>"
```
Succès :
```json
{ "success": true, "message": "Édition en cours récupérée avec succès.",
  "data": { "id": 1, "year": 2027, "title": "ADOSSA-GADAO 2027", "status": "published", "program": [ … ] } }
```
Validation (422) :
```json
{ "success": false, "message": "Les informations fournies sont invalides.",
  "errors": { "email": ["Le champ adresse e-mail est obligatoire."] } }
```
Autres erreurs : 401 `Authentification requise.` · 403 `Accès interdit.` · 404 `Ressource introuvable.` · 409 conflit · 429 `Trop de requêtes.` (+ `Retry-After`) · 500 `Une erreur serveur est survenue.` (détails uniquement si `APP_DEBUG=true`).

## 12. Sécurité
Mots de passe hachés (bcrypt) et jamais exposés · `role`/`status` hors `$fillable` · limitation de débit (connexion 5/min par e-mail+IP, inscription, formulaires publics, publications) ·
champ « honeypot » `website` sur les formulaires publics (un robot qui le remplit est rejeté ; **ne pas l'afficher** côté React, ou le masquer visuellement) ·
nettoyage HTML des saisies · requêtes préparées Eloquent · exports CSV protégés contre l'injection de formules · réponses identiques pour e-mail inconnu (réinitialisation, newsletter) ·
transactions sur les opérations critiques · CORS restreint aux origines listées. Un captcha (Turnstile/hCaptcha) peut être ajouté sur `throttle:forms` si des abus apparaissent.

## 13. Mise en production
```bash
composer install --no-dev --optimize-autoloader
php artisan migrate --force                 # JAMAIS migrate:fresh en production
php artisan db:seed --class=SettingsSeeder  # seulement les paramètres de base, jamais DemoSeeder
php artisan admin:create comite@exemple.com "Nom Admin"                 # mot de passe saisi de façon masquée
php artisan config:cache && php artisan route:cache
```
**Stockage des fichiers** : le disque `local` écrit dans `storage/app/private`. Sur Railway, le système de fichiers est effacé à chaque déploiement : montez un volume sur ce dossier (en général `/app/storage/app/private`) ou passez `ADOSSA_STORAGE_DISK` sur `s3`, sinon les images et PDF envoyés disparaissent au prochain déploiement.
`APP_ENV=production`, `APP_DEBUG=false`, HTTPS, `FRONTEND_URL` = URL réelle du front, e-mail réel + `ADOSSA_MAIL_ENABLED=true`,
sauvegardes de la base **et** de `storage/app/private`. Planificateur : `* * * * * php artisan schedule:run` (purge des jetons expirés).

## 14. Reste à faire et décisions ouvertes
- **Exécuter et corriger** : migrations MySQL + `php artisan test` (voir l'avertissement en tête).
- **« Proposer un contenu »** (page Culture du frontend) : pas de table dédiée dans la spécification → à décider (voir `docs/frontend-integration.md`).
- **Règles d'éligibilité et dates** du concours : à fournir par le comité (paramètres prévus, rien d'inventé).
- **Visites du mois** : non implémentées ; le tableau de bord renvoie `available: false`.
- **Mode d'authentification en production** : jeton Bearer (livré) ou cookie HttpOnly.
- **Traduction des messages** : `lang/fr` minimal fourni ; le paquet `laravel-lang/lang` peut le compléter.
- Hors périmètre de cette phase : frontend, déploiement, stockage externe, captcha, suivi des visites.

# mhoudin.fr — portail personnel

Portail informatique personnel : accueil, portfolio, documentations, bot Discord, projets, services et espace privé.

- Conception : [docs/01-dossier-conception.md](docs/01-dossier-conception.md)
- Identité visuelle : [docs/02-identite-visuelle.md](docs/02-identite-visuelle.md)

## Pile

Laravel 13, Inertia 3, React 19, TypeScript, Tailwind 4, MariaDB, Vite (vite-plus). Point de départ : le starter kit React officiel de Laravel, avec Fortify. L'inscription publique est désactivée ; la double authentification est disponible.

React est compilé à l'avance (`npm run build`) : en production, Apache sert `public/` et aucun processus Node ne tourne.

## Prérequis

- PHP 8.3 avec les extensions intl, pdo_mysql, mbstring, fileinfo, gd, zip, bcmath
- Composer 2
- Node 22 (requis par Vite 8)
- MariaDB 10.6 ou plus récent

## Installation en local

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Créer la base et un utilisateur dédié, puis renseigner `DB_*` dans `.env` :

```sql
CREATE DATABASE portail CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'portail'@'127.0.0.1' IDENTIFIED BY '...';
GRANT ALL PRIVILEGES ON portail.* TO 'portail'@'127.0.0.1';
```

Ensuite :

```bash
php artisan migrate --seed          # tables + données de référence (aucun compte)
php artisan db:seed --class=WixImportSeeder   # reprise du portfolio Wix (une seule fois)
php artisan db:seed --class=BotImportSeeder   # commandes, modules et versions du bot (une seule fois)
php artisan portal:create-admin     # crée le compte administrateur (mot de passe demandé, 12 caractères minimum)
composer run dev                    # serveur PHP, file d'attente, logs et Vite
```

Les tests utilisent une base séparée, `portail_test` (voir `phpunit.xml`), à créer avec les mêmes droits.

### Sous Windows avec WAMP

Le script `scripts/dev.ps1` utilise le PHP de WAMP (celui du PATH n'a pas le pilote MariaDB) et démarre MariaDB s'il ne tourne pas :

```powershell
powershell -ExecutionPolicy Bypass -File .\scripts\dev.ps1                                # site sur http://127.0.0.1:8000
powershell -ExecutionPolicy Bypass -File .\scripts\dev.ps1 artisan portal:create-admin    # toute commande artisan
```

## Commandes utiles

| Commande                          | Rôle                                                                                    |
| --------------------------------- | --------------------------------------------------------------------------------------- |
| `php artisan test`                | tests PHP                                                                               |
| `composer lint`                   | mise en forme PHP (Pint)                                                                |
| `composer types:check`            | analyse statique (Larastan, niveau 7)                                                   |
| `npm run types:check`             | vérification TypeScript                                                                 |
| `npm run check`                   | mise en forme et lint du front                                                          |
| `npm run build`                   | compilation du front dans `public/build`                                                |
| `php artisan portal:create-admin` | crée un administrateur ou promeut un compte existant                                    |
| `php artisan portal:demo`         | ajoute des données de démonstration marquées « [Démo] » (`--remove` pour les supprimer) |

## Organisation

- `app/Enums` : statuts, visibilités, types (libellés en français)
- `app/Models` : modèles ; `app/Models/Concerns` : slug, publication, ordre, tags, médias
- `config/portal.php` : nom affiché, liens publics, rubriques du menu (une rubrique n'apparaît que si sa route existe)
- `routes/web.php` : pages publiques ; `routes/space.php` : espace privé (connexion + rôle admin vérifiés par le serveur)
- `app/Support/Markdown.php` : rendu Markdown côté serveur (HTML brut retiré, liens dangereux refusés, ancres et sommaire des titres) ; le HTML des documentations est recalculé à l'enregistrement
- `/docs/{catégorie}/{slug}` : documentations ; une doc sans catégorie est servie sous `/docs/general/…` ; une doc privée n'est visible que d'un administrateur connecté (vérifié côté serveur, en-tête `X-Robots-Tag: noindex`)
- `/projets/{slug}` : fiches projets publiées ; un dépôt GitHub n'est affiché que s'il est lié à un projet (la synchronisation de la phase 6 ne récupérera que les dépôts publics)
- `/services/{slug}` : état et disponibilité des services publics ; statut affiché = maintenance manuelle, puis mesure automatique, puis statut manuel ; `check_url` et `kuma_monitor_id` ne sont jamais envoyés au navigateur (les mesures automatiques arrivent en phase 6)
- `/espace` : tableau de bord privé (l'ancienne adresse `/dashboard` y redirige) ; `/espace/docs` : documentations privées publiées
- `/admin/docs` : liste, création et édition des documentations (éditeur Markdown CodeMirror, aperçu calculé par le serveur, historique des versions avec restauration, suppression réversible côté base) ; `/admin/categories/doc` : catégories et sous-catégories
- `/admin/projets` : fiches projets (description et objectifs en Markdown, technologies, documentations liées, dépôt GitHub choisi parmi les dépôts publics synchronisés) et historique des évolutions ; la date « dernière mise à jour » suit la plus récente évolution parue ; `/admin/categories/project` : catégories des projets
- `/admin/services` : services (surveillance, statut manuel, visibilité) et incidents (déclarer, clore, modifier) ; l'adresse sondée et l'identifiant Uptime Kuma ne sortent que vers cet écran ; `/admin/categories/service` : catégories des services
- `/admin/bot` : ce que le portail affiche du bot (présentation, lien d'invitation, modules, commandes, versions) ; ces écrans ne modifient jamais le bot ni sa base ; les sous-commandes reprises du dépôt du bot sont conservées à la modification d'une commande
- `/admin/portfolio` : profil (nom, accroche, présentation), missions (sections en Markdown, technologies, compétences du référentiel BTS, publication), expériences, formations (obtention jamais supposée), compétences par catégorie (niveau facultatif, rien n'est affiché sans niveau), organismes et établissements, pages libres sous `/portfolio` ; `/admin/categories/mission` : catégories des missions
- `/admin/accueil` : blocs de l'accueil (ordre, affiché ou masqué, titre, nombre d'éléments, accroche et texte de la présentation ; un bloc sans contenu n'est pas affiché) ; `/admin/parametres` : nom du site, nom affiché, description par défaut, liens GitHub et LinkedIn, e-mail de contact (table `settings`, clé `site` ; un champ vide reprend la valeur de `config/portal.php`, donc du `.env`)
- `/admin/medias` : médiathèque (envoi de 10 fichiers à la fois, 10 Mo chacun au plus ; type vérifié sur le contenu, SVG refusé, nom aléatoire). Images JPEG/PNG/WebP réencodées en WebP (480, 960, 1600 px) dans `public/media` ; autres fichiers dans `storage/app/media`, servis par `/fichiers/{id}` après vérification des droits. Pièces jointes des documentations (même visibilité que la doc) et `/admin/portfolio/documents` (public, accessible par lien signé, ou privé) : toujours stockées en privé. Prérequis serveur : extension PHP `gd` avec WebP, `upload_max_filesize` et `post_max_size` d'au moins 10 Mo
- `/espace/notes` : notes personnelles en Markdown (recherche plein texte, catégories `/admin/categories/note`, épinglage) ; chaque requête passe par `Note::ownedBy` : une note d'un autre compte répond 404, et aucune note n'apparaît sur le site public
- Surveillance HTTP intégrée : `app/Services/Monitoring/HttpServiceChecker.php`. Commandes `portal:check-services` (toutes les 5 minutes) et `portal:prune-service-checks` (mesures brutes gardées 90 jours, statistiques par jour conservées). Planification dans `routes/console.php`, à activer sur le serveur avec une seule ligne cron : `* * * * * cd /chemin/du/site && php artisan schedule:run >> /dev/null 2>&1`. Variables : `PORTAL_HTTP_CHECKS` (true/false) et `PORTAL_HTTP_SLOW_MS` (seuil « dégradé », 2000 ms par défaut). L'adresse vérifiée n'est jamais envoyée aux visiteurs. En local sous WAMP, lancer les tests avec `XDEBUG_MODE=off` : Xdebug en mode « develop » fait planter PHP sur les connexions refusées simulées.
- Synchronisation GitHub : `app/Services/Github/GithubSync.php`, commande `portal:sync-github` (toutes les heures) et écran `/admin/github`. Seuls les dépôts publics du compte sont lus (forks exclus par défaut). Un dépôt devenu privé ou supprimé quitte le cache, et le projet lié perd son lien. En cas d'erreur, le cache reste intact. Le dépôt est lié à un projet sur la fiche du projet. Variables : `PORTAL_GITHUB_USERNAME` (sinon déduit du lien GitHub des paramètres), `PORTAL_GITHUB_SYNC`, `PORTAL_GITHUB_FORKS`, et `GITHUB_TOKEN` (facultatif, jeton fine-grained en lecture seule limité aux dépôts publics, jamais envoyé au navigateur).
- Liaison avec le bot Discord : `POST /api/integrations/discord/heartbeat` (toutes les 60 s) et `POST /api/integrations/discord/commands` (au démarrage du bot puis chaque jour). Les routes sont déclarées dans `routes/integrations.php` (groupe « api » : ni session ni CSRF), avec un débit limité à 20 requêtes par minute. Chaque envoi est signé (en-têtes `X-Portal-Timestamp`, `X-Portal-Signature: sha256=` + HMAC-SHA256 de « horodatage.corps »), vérifié par `VerifyBotSignature` avec 5 minutes d'écart au plus. Secret : `PORTAL_BOT_SECRET` (32 caractères minimum, identique à `PORTAL_SECRET` du bot) ; vide, les routes répondent 404. Le bot passe hors ligne après 3 minutes sans signal. Les commandes reçues remplacent celles de même nom ; les commandes saisies à la main sont conservées. Côté bot : `src/core/integrations/portal.ts`, documenté dans son README.
- Référencement : `/robots.txt` et `/sitemap.xml` sont générés par `app/Http/Controllers/Public/SeoController.php` (il n'y a plus de `public/robots.txt` statique). Le sitemap ne liste que les contenus publiés et publics, comme un visiteur non connecté les voit. Hors production (ou avec `PORTAL_INDEXABLE=false`), `robots.txt` interdit tout le site. Le gabarit `app.blade.php` porte le lien canonique, Open Graph (dont `og:url`), `twitter:card`, et sur l'accueil des données structurées JSON-LD (WebSite et Person, construites seulement à partir des paramètres du site). Avant la mise en ligne, retirer les données de démonstration (`php artisan portal:demo --remove`), sinon elles figurent dans le sitemap.
- Traductions françaises des messages Laravel (validation, mots de passe…) : `lang/fr`, générées par `laravel-lang/common` (dépendance de développement, les fichiers produits sont versionnés)
- `database/data/bot-import.json` : instantané du dépôt BOT-DISCORD (docs/commandes.md, README, commits V3.x.0), chargé par `BotImportSeeder` ; le portail ne lit jamais la base du bot
- `database/seeders/ReferenceDataSeeder.php` : compétences du référentiel BTS SIO et blocs d'accueil par défaut

## Sécurité

- Aucun secret dans le front ni dans le dépôt : tout passe par `.env`.
- Les pages privées sont protégées par des middlewares côté serveur (`auth`, `admin`).
- Les URL de sonde des services (`check_url`) ne sont jamais sérialisées vers le front.
- Derrière le tunnel Cloudflare, renseigner `TRUSTED_PROXIES` avec l'adresse du connecteur cloudflared, sinon tous les visiteurs partagent la même IP pour la limitation de débit.

L'infrastructure (Proxmox, conteneur Debian, Apache, tunnel Cloudflare) est gérée hors de ce dépôt.

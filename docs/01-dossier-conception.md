# Dossier de conception — Portail personnel mhoudin.fr

Phase 1 : audit et conception. Version du 10/12/2026, **validée le 10/12/2026**. Les réponses reçues sont intégrées au §12.

## Sommaire

1. [Audit de l'ancien portfolio Wix](#1-audit-de-lancien-portfolio-wix)
2. [Analyse de JBSAN (inspiration)](#2-analyse-de-jbsan-inspiration)
3. [Audit du bot Discord existant](#3-audit-du-bot-discord-existant)
4. [Rubriques et séparation portail / portfolio](#4-rubriques-et-séparation-portail--portfolio)
5. [Architecture technique](#5-architecture-technique)
6. [Modèle de données](#6-modèle-de-données)
7. [Organisation du frontend](#7-organisation-du-frontend)
8. [Intégrations externes](#8-intégrations-externes)
9. [Sécurité](#9-sécurité)
10. [SEO et performances](#10-seo-et-performances)
11. [Difficultés techniques identifiées](#11-difficultés-techniques-identifiées)
12. [Questions à trancher](#12-questions-à-trancher)
13. [Suite : phases 2 à 7](#13-suite--phases-2-à-7)

---

## 1. Audit de l'ancien portfolio Wix

Source : https://matteohoudin.wixsite.com/mhoudin, 32 pages lues (toutes en HTTP 200). Le site date de 2023. Il n'a pas de sitemap.

### 1.1 Structure actuelle

| Menu                      | Pages                                                                   |
| ------------------------- | ----------------------------------------------------------------------- |
| Accueil                   | « HOUDIN MATTEO — ETUDIANT EN BTS SIO SISR »                            |
| Présentation              | À propos ; BTS SIO (et 2 sous-pages : option SISR, option SLAM)         |
| Missions professionnelles | Semestre 1 (4 missions), Semestre 2 (3), Semestre 3 (6), Semestre 4 (2) |
| Stages                    | Organisation (Pôle universitaire de Vichy) ; Mission (GLPI)             |
| Apprentissage             | Organisation (Mairie de Commentry) ; Missions (3)                       |
| Contact                   | Téléphone, e-mail, LinkedIn, formulaire                                 |

Problèmes de structure : slugs Wix hérités de copies (`copie-de-mission-1-4`…), libellés de menu différents des titres, liens « Retour » parfois faux, images sans rapport avec le texte (logo Django CMS sur la mission Windows, par exemple).

### 1.2 Contenu récupérable (sans invention)

**Présentation** : étudiant en BTS SIO au lycée Albert Londres (Cusset), venant d'un BAC PRO Systèmes Numériques. Raisons du choix de l'établissement. Bouton « Télécharger CV » (fichier non récupérable).

**Formations**

- BAC PRO Systèmes Numériques : établissement et année non indiqués.
- BTS SIO option SISR, lycée Albert Londres, Cusset : septembre 2022 → juin 2024 (dates confirmées lors d'un échange précédent).
- Licence à HESIAS Clermont-Ferrand, 2024-2025 : absente du Wix, intitulé exact inconnu.

**Expériences**

| Type          | Organisation                | Service                                                                                                | Période connue                                       |
| ------------- | --------------------------- | ------------------------------------------------------------------------------------------------------ | ---------------------------------------------------- |
| Stage         | Pôle universitaire de Vichy | Service informatique (1 responsable, 1 technicien, collaboration audiovisuel, IUT d'Allier, Cavilam)   | 25/05/2023 → 23/06/2023 _(2022 sur le Wix, corrigé)_ |
| Apprentissage | Mairie de Commentry         | Service informatique (1 personne : réseau et équipements de la mairie, de la commune et des alentours) | Missions entre 10/2023 et 02/2024                    |

**Missions** : 18 fiches, dont 16 avec un contenu réel. Champs disponibles sur chaque fiche : titre, période, objectifs, productions, technologies, compétences BTS travaillées, avis personnel.

| Contexte      | N°  | Mission                                                              | Période                                         | Technologies citées                                         |
| ------------- | --- | -------------------------------------------------------------------- | ----------------------------------------------- | ----------------------------------------------------------- |
| Semestre 1    | 1   | Recherches métiers, CV, mail de motivation, entretien                | 07/09 → 21/10/2022                              | —                                                           |
| Semestre 1    | 2   | Appel d'offres PC fixes et portables (entreprise fictive IT Partner) | 09/11 → 30/11/2022                              | —                                                           |
| Semestre 1    | 3   | Réseau poste à poste                                                 | 08/12/2022 → 29/01/2023                         | Windows 10, NTFS                                            |
| Semestre 1    | 4   | Mise en réseau d'une salle                                           | 07/12/2022 → 07/01/2023 _(source : « 2022 »)_   | Visio                                                       |
| Semestre 2    | 5   | Yumi : clé multiboot, gestionnaires de mots de passe                 | 25/01 → 08/03/2023                              | Yumi, Debian, Windows 11, Clonezilla                        |
| Semestre 2    | 6   | Présence en ligne (site des AMAP)                                    | 30/03 → 09/05/2023                              | Django CMS, VirtualBox                                      |
| Semestre 2    | 7   | Refonte réseau commutation-routage (Broker'Info)                     | 15/03 → 05/04/2023 _(2022 sur le Wix, corrigé)_ | Packet Tracer, Cisco 1841, Catalyst 2950, TFTP, VTP, NAT    |
| Semestre 3    | 1   | Travail collaboratif (HSH Bordeaux)                                  | 05/09 → 03/10/2023                              | Nextcloud, Fedora, LDAP                                     |
| Semestre 3    | 2   | Administration Windows (HSH Bordeaux)                                | 08/09 → 02/10/2023                              | Windows Server 2022, AD, DNS, DHCP, DFS                     |
| Semestre 3    | 3   | Téléphonie Asterisk                                                  | 10/10 → 01/12/2023                              | Asterisk, Fedora 38, DHCP, TFTP, Postfix, Dovecot, Cisco IP |
| Semestre 3    | 4   | GLPI / OCS                                                           | 12/10 → 21/12/2023                              | GLPI, OCS Inventory, Fedora                                 |
| Semestre 3    | 5   | Redondance d'infrastructure                                          | 14/11 → 20/11/2023                              | Packet Tracer, STP, EtherChannel, HSRP                      |
| Semestre 3    | 6   | Supervision Nagios                                                   | 21/11 → 28/11/2023                              | Nagios, nagiosgraph, SNMP                                   |
| Semestre 4    | 1   | Plateforme de virtualisation                                         | « en cours »                                    | ESXi, TrueNAS, vCenter (VCSA), LDAP (résumé seulement)      |
| Semestre 4    | 2   | HAProxy                                                              | « en cours »                                    | HAProxy, LAMP, Fedora 38 (résumé seulement)                 |
| Stage         | —   | GLPI                                                                 | 25/05 → 23/06/2023                              | GLPI, WampServer, GPO                                       |
| Apprentissage | 1   | GLPI (inventaire, réservations)                                      | 23/10 → 27/10/2023                              | GLPI, GPO                                                   |
| Apprentissage | 2   | Interventions (6 interventions listées)                              | —                                               | Outlook, SMB                                                |
| Apprentissage | 3   | Omnispace (extranet)                                                 | 02/01 → 08/02/2024                              | Solution hébergée en cloud                                  |

**Compétences BTS citées** (référentiel réel) : Gérer le patrimoine informatique ; Répondre aux incidents et aux demandes d'assistance et d'évolution ; Développer la présence en ligne de l'organisation ; Travailler en mode projet ; Mettre à disposition des utilisateurs un service informatique ; Organiser son développement professionnel.

**Pages génériques BTS** : présentation du BTS SIO et des options SISR et SLAM, partenaires (Cisco, CyberEdu, Microsoft, Stormshield, Visual Paradigm, VMware), photos de salles.

### 1.3 Éléments manquants (emplacements « à compléter »)

- CV (bouton présent, fichier inaccessible).
- Productions des missions : tutoriels, devis, schémas, fichiers Packet Tracer. Aucun lien de téléchargement sur le Wix.
- Contenu des missions Virtualisation et HAProxy (pages « en cours »).
- BAC PRO : établissement et année.
- Licence HESIAS : intitulé, contenu, éventuelles missions.
- Expériences postérieures à 2024 : aucune information.
- Niveaux de compétence : jamais renseignés, à saisir par toi.
- Captures d'écran réelles : les images Wix sont surtout des logos d'éditeurs. Seules les photos de salles et une capture Omnispace sont personnelles.

### 1.4 Traitement prévu

- Reprise du texte avec correction de l'orthographe (une quarantaine de fautes relevées : « mon permis », « mal grès », « oganisation »…), sans changer le sens.
- Logos d'éditeurs non repris (droits) : ils seront remplacés par les fiches « technologies » du portail.
- Contact : pas de téléphone public. E-mail et LinkedIn à confirmer.
- Toutes les données reprises seront chargées par un seeder `WixImportSeeder` et marquées « reprise Wix », pour pouvoir les relire.

---

## 2. Analyse de JBSAN (inspiration)

Simple source d'idées. Rien n'est copié : ni design, ni textes, ni images, ni code.

| Ce qui est bien                                         | Ce que je retiens pour ton portail                                      |
| ------------------------------------------------------- | ----------------------------------------------------------------------- |
| Cartes d'outils avec logo, sous-titre et bouton d'accès | Cartes « service » avec icône, description, URL et pastille de statut   |
| Statut délégué à Uptime Kuma                            | Même principe, mais statut affiché **dans** le portail                  |
| Bascule thème sombre/clair                              | Bascule visible dans l'en-tête, pas cachée dans un panneau              |
| Recherche et catégories sur le blog                     | Recherche globale + catégories hiérarchisées (pas 25 catégories à plat) |

| Points faibles observés                                       | Réponse prévue                                              |
| ------------------------------------------------------------- | ----------------------------------------------------------- |
| Accueil très long qui mélange profil, projets, outils et blog | Accueil en blocs courts, chaque bloc renvoie à sa rubrique  |
| Projets, outils et services présentés de la même façon        | Trois types de fiches distincts, avec des champs différents |
| Projets sans date, statut ni page de détail                   | Statut, dates et page détaillée pour chaque projet          |
| Cartes « Plus de détails » sans lien                          | Une carte n'est cliquable que si elle a une destination     |
| Aucune date de mise à jour ni d'état des services             | « Dernière vérification » et « mis à jour le » partout      |
| Widgets Spotify/Steam, effets de curseur                      | Aucun gadget : animations discrètes seulement               |

---

## 3. Audit du bot Discord existant

Dépôt local `BOT-DISCORD`, version **3.7.0**.

- **Pile** : TypeScript, Node ≥ 20.12, discord.js 14, **PostgreSQL** + Prisma, logs Pino, déploiement systemd ou Docker Compose.
- **Architecture** : un cœur (`core/` : client, config, handlers, scheduler, httpClient sécurisé, bus d'événements) et des modules indépendants (`modules/<module>/module.ts` + commandes, événements, composants, services), activables par serveur.
- **Modules** : administration, modération (cas numérotés, sanctions progressives, contestations), logs, bienvenue, divertissement, sondages, utilitaires, niveaux, économie, suggestions, événements, **flux RSS**, **gaming** (jeux gratuits et promotions), **sécurité** (anti-raid, anti-spam, anti-phishing, quarantaine, vérification).
- **Documentation** : `docs/commandes.md` est généré depuis le code (`npm run docs:commands`).
- **Historique** : les commits suivent la forme `feat: V3.x.0 - …` (V3.0.0 → V3.7.0). C'est une base réelle pour l'historique des évolutions.

Ce qui n'existe pas dans le bot :

- **Aucun serveur HTTP** : rien n'expose aujourd'hui le statut, l'uptime ou le nombre de serveurs.
- **Aucun système de patchnotes** : il sera géré dans l'administration du portail, pas inventé côté bot.

L'intégration proposée est décrite au [§8.1](#81-bot-discord).

---

## 4. Rubriques et séparation portail / portfolio

### 4.1 Arborescence publique

```text
/                          Accueil (portail)
/portfolio                 Présentation du profil
  /parcours                Formations, diplômes, certifications
  /competences             Compétences par catégorie
  /experiences             Stages, alternances, emplois
  /experiences/{slug}      Fiche organisation + missions liées
  /missions                Liste filtrable (entreprise, contexte, année, catégorie)
  /missions/{slug}         Fiche mission détaillée
  /documents               Documents publics (CV…)
  /bts-sio                 Pages génériques BTS (SISR, SLAM, salles)
/docs                      Bibliothèque documentaire
  /docs/{categorie}/{slug} Une documentation
/bot                       Présentation du bot
  /bot/commandes           Commandes par module
  /bot/evolutions          Patchnotes / historique
/projets                   Liste, filtres, recherche
  /projets/{slug}          Fiche projet
/services                  Vitrine des services + statut
  /services/{slug}         Détail (disponibilité, historique)
/recherche                 Recherche globale (contenus publics)
/connexion                 Authentification
```

### 4.2 Espace privé

```text
/espace                    Tableau de bord
/espace/notes              Notes personnelles
/espace/docs               Documentations privées (lecture)
/admin/...                 Administration : accueil, portfolio, docs, bot,
                           projets, services, actualités, médias,
                           catégories, tags, utilisateurs, paramètres
```

### 4.3 Règle de séparation

|                     | Portail (accueil)                                            | Portfolio                                                         |
| ------------------- | ------------------------------------------------------------ | ----------------------------------------------------------------- |
| Rôle                | Centre de l'écosystème : ce que je construis et fais tourner | Qui je suis : parcours, compétences, expériences                  |
| Contenus            | Projets, docs, bot, services, actualités, GitHub             | Profil, formations, compétences, expériences, missions, documents |
| Tables              | `projects`, `documentations`, `services`, `bot_*`, `news`    | `portfolio_*`, `educations`, `skills`, `experiences`, `missions`  |
| Lien entre les deux | Une carte « Portfolio » parmi les raccourcis, rien de plus   | Lien de retour vers le portail dans l'en-tête                     |

Seuls référentiels partagés : `technologies`, `media` et `tags`. Ils sont transverses sans mélanger les contenus. Une compétence et un projet peuvent pointer vers la même technologie « Proxmox ».

L'accueil ne propose **aucun bloc** de type parcours, compétences ou expériences : la liste des types de blocs ne les contient pas (contrainte dans le code, pas seulement une convention).

---

## 5. Architecture technique

### 5.1 Pile

| Couche   | Choix                                           | Remarque                                                        |
| -------- | ----------------------------------------------- | --------------------------------------------------------------- |
| Backend  | Laravel (version stable courante, 13 à ce jour) | PHP 8.3 minimum, compatible avec ton WAMP 8.3.6                 |
| Pont     | Inertia.js 2                                    | Une seule application, routes et autorisations côté Laravel     |
| Frontend | React 19 + TypeScript                           | Base : starter kit React officiel de Laravel                    |
| UI       | Tailwind CSS 4 + composants shadcn/ui (Radix)   | Composants accessibles, copiés dans le projet donc modifiables  |
| BDD      | MariaDB 10.11+ / 11                             | Recherche FULLTEXT native                                       |
| Build    | Vite                                            | Fichiers compilés dans `public/build`, aucun Node en production |
| Auth     | Laravel Fortify (fourni par le starter kit)     | Connexion, limitation, réinitialisation, 2FA facultative        |

Le starter kit fournit déjà connexion, réinitialisation du mot de passe, gestion du profil, thème clair/sombre et la configuration TypeScript/Tailwind. On part donc d'une base testée au lieu de tout réécrire.

**Changement par rapport au projet précédent.** Le premier projet (Laravel + Filament + Blade) n'est plus dans ce dossier. Filament repose sur Livewire et ne cohabite pas proprement avec une administration React. Ta nouvelle consigne impose React pour l'administration, donc l'administration sera **développée en React** avec des composants CRUD réutilisables (voir §7). Cela représente plus de travail qu'avec Filament, mais l'interface restera unifiée.

**Node.** Ta machine a Node 20.12. Les versions récentes de Vite demandent Node ≥ 20.19. Je recommande de passer à **Node 22 LTS**, la version que ton bot recommande aussi. Sinon, je fige Vite 6.

### 5.2 Organisation backend (modulaire sans excès)

```text
app/
├── Http/Controllers/
│   ├── Public/         HomeController, SearchController, SitemapController
│   ├── Portfolio/      ProfileController, MissionController, ExperienceController…
│   ├── Docs/           DocumentationController, AttachmentController
│   ├── Bot/            BotController
│   ├── Projects/       ProjectController
│   ├── Services/       ServiceController
│   ├── Space/          DashboardController, NoteController
│   ├── Admin/          un contrôleur CRUD par ressource
│   └── Api/Integrations/ DiscordHeartbeatController
├── Models/             un modèle par table, traits partagés (HasSlug, Publishable, Sortable, HasMedia, HasTags)
├── Policies/           une policy par ressource : toute autorisation passe par là
├── Http/Requests/      validation côté serveur (FormRequest)
├── Services/
│   ├── Markdown/       rendu, assainissement, table des matières
│   ├── Media/          stockage, variantes d'images
│   └── Integrations/
│       ├── Contracts/  IntegrationInterface (isEnabled, health)
│       ├── Discord/    vérification de signature, mapping
│       ├── GitHub/     client, synchronisation
│       └── UptimeKuma/ client, synchronisation
├── Jobs/               SyncGitHubRepositories, SyncUptimeKuma, CheckHttpServices
└── Console/Commands/   portal:create-admin, portal:prune-checks…
routes/
├── web.php             public + portfolio
├── space.php           espace privé et admin (middleware auth + vérif. rôle)
└── integrations.php    endpoints machine (signature HMAC, sans session)
```

Les traits `Publishable` (`status` brouillon/publié, `published_at`) et `Sortable` (`position`) portent les comportements communs. Chaque rubrique garde ses propres modèles, contrôleurs et pages.

### 5.3 Tâches planifiées et arrière-plan

- Une seule ligne cron : `* * * * * php artisan schedule:run`.
- File d'attente en base (`QUEUE_CONNECTION=database`), vidée par le planificateur (`queue:work --stop-when-empty` chaque minute). Pas besoin de démon supplémentaire. Un service systemd reste possible si tu le préfères.
- Cache : driver `database` ou `file`. Redis n'est pas nécessaire à cette échelle.

| Tâche                                                   | Fréquence                                    |
| ------------------------------------------------------- | -------------------------------------------- |
| Synchronisation Uptime Kuma                             | 1 min                                        |
| Vérification HTTP des services sans Kuma                | 5 min                                        |
| Bot : passage en « hors ligne » sans heartbeat          | 1 min                                        |
| Synchronisation GitHub                                  | 1 h                                          |
| Purge des mesures anciennes (> 90 j, agrégées par jour) | quotidienne                                  |
| Sitemap                                                 | régénéré à chaque publication (pas de tâche) |

---

## 6. Modèle de données

Conventions : `id`, `created_at` et `updated_at` partout ; `slug` unique et indexé pour toutes les ressources publiques ; `status` (`draft`/`published`) et `published_at` pour les contenus publiables ; `position` pour l'ordre manuel ; suppression douce (`deleted_at`) sur les contenus éditoriaux.

### 6.1 Socle

| Table                | Champs principaux                                                                                                                                              |
| -------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `users`              | name, email, password, role (`admin`, `editor` plus tard), 2FA                                                                                                 |
| `settings`           | key, value (JSON) : nom du site, SEO par défaut, liens sociaux, e-mail de contact                                                                              |
| `media`              | disk (`public`/`private`), path, mime, size, width, height, alt, title, folder, variants (JSON)                                                                |
| `mediables`          | media_id, mediable (polymorphe), collection (`cover`, `gallery`, `attachment`), position                                                                       |
| `categories`         | scope (`project`, `doc`, `note`, `service`, `mission`), parent_id, name, slug, position                                                                        |
| `tags` / `taggables` | tags polymorphes                                                                                                                                               |
| `technologies`       | name, slug, icon, color, url : référentiel partagé                                                                                                             |
| `news`               | title, slug, body, scope (`portal`, `bot`, `project`, `service`), related (polymorphe facultatif), statut                                                      |
| `activity_events`    | subject (polymorphe), type (`created`, `updated`, `published`, `release`), title, is_public, occurred_at : alimente le fil d'actualité, généré automatiquement |
| `home_blocks`        | type (enum limité aux blocs du portail), title, settings (JSON : nombre, sélection manuelle), is_visible, position                                             |

### 6.2 Portfolio

| Table                                      | Champs principaux                                                                                                                                                                                                                                                                                               |
| ------------------------------------------ | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `portfolio_profile`                        | une ligne : headline, presentation, objectives, domains, photo                                                                                                                                                                                                                                                  |
| `institutions`                             | name, city, url (établissements scolaires)                                                                                                                                                                                                                                                                      |
| `educations`                               | institution_id, type (`diplôme`, `formation`, `certification`), title, speciality, start, end, obtained, description                                                                                                                                                                                            |
| `organizations`                            | name, city, url, description, logo (entreprises)                                                                                                                                                                                                                                                                |
| `experiences`                              | organization_id, type (`stage`, `alternance`, `emploi`), role, department, start, end, description                                                                                                                                                                                                              |
| `skill_categories`                         | les 8 catégories demandées, ordonnables                                                                                                                                                                                                                                                                         |
| `skills`                                   | skill_category_id, name, description, level (nullable, saisi par toi seulement)                                                                                                                                                                                                                                 |
| `skill_technology`                         | pivot                                                                                                                                                                                                                                                                                                           |
| `competencies`                             | référentiel BTS (code, libellé)                                                                                                                                                                                                                                                                                 |
| `missions`                                 | experience_id (nullable), education_id (nullable : missions de formation), context (`formation`, `stage`, `alternance`, `professionnel`), category_id, title, slug, period_start, period_end, period_label, context_text, objectives, problem, work_done, solutions, results, personal_review, statut, position |
| `mission_technology`, `mission_competency` | pivots                                                                                                                                                                                                                                                                                                          |
| `portfolio_documents`                      | title, type (`cv`, `attestation`, `présentation`…), media_id, visibility (`public`, `link`, `private`), position                                                                                                                                                                                                |
| `pages`                                    | pages libres (BTS SIO, SISR, SLAM, salles) : title, slug, body, section                                                                                                                                                                                                                                         |

Le classement des missions par entreprise, expérience, année ou catégorie se fait avec ces clés et `period_start` : pas de table supplémentaire.

### 6.3 Documentations

| Table                     | Champs principaux                                                                                                                                                                                  |
| ------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `documentations`          | category_id (catégories en arbre, scope `doc`), title, slug, excerpt, body_md, body_html (rendu en cache), toc (JSON), visibility (`public`, `private`), statut, published_at, position, author_id |
| `documentation_revisions` | documentation_id, body_md, title, user_id, created_at : historique, une révision par enregistrement                                                                                                |
| Fichiers joints           | via `mediables` (collection `attachment`)                                                                                                                                                          |

Index `FULLTEXT(title, excerpt, body_md)` pour la recherche.

### 6.4 Projets

| Table                                         | Champs principaux                                                                                                                                                                                                                    |
| --------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| `projects`                                    | category_id, name, slug, summary, description, objectives, status (`dev`, `prod`, `pause`, `done`, `abandoned`), started_at, last_update_at, demo_url, is_featured, github_repository_id (nullable), statut de publication, position |
| `project_technology`, `documentation_project` | pivots                                                                                                                                                                                                                               |
| `project_updates`                             | project_id, version, title, body, published_at : historique des évolutions                                                                                                                                                           |
| `github_repositories`                         | github_id, full_name, description, language, languages (JSON), stars, html_url, pushed_at, is_private, synced_at                                                                                                                     |

### 6.5 Services

| Table                 | Champs principaux                                                                                                                                                  |
| --------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| `services`            | category_id, name, slug, description, public_url, icon, monitoring (`none`, `uptime_kuma`, `http`), kuma_monitor_id, check_url, manual_status, is_public, position |
| `service_checks`      | service_id, status (`up`, `degraded`, `down`, `maintenance`), response_ms, checked_at : brut sur 90 jours                                                          |
| `service_daily_stats` | service_id, date, uptime_pct, avg_response_ms : agrégats conservés                                                                                                 |
| `service_incidents`   | service_id, started_at, ended_at, title, note (public)                                                                                                             |

Le statut affiché suit cet ordre : maintenance manuelle, puis Kuma ou HTTP, puis statut manuel.

### 6.6 Bot Discord

| Table                | Champs principaux                                                                         |
| -------------------- | ----------------------------------------------------------------------------------------- |
| `bot_profile`        | une ligne : description, objectifs, lien d'invitation (facultatif), avatar                |
| `bot_features`       | module, title, description, media, position, is_upcoming (« prochaines fonctionnalités ») |
| `bot_commands`       | module, name, description, options (JSON), source (`sync`, `manual`)                      |
| `bot_releases`       | version (unique), title, notes_md, released_at, source (`manual`, `bot`) : patchnotes     |
| `bot_status`         | une ligne : online, version, started_at, guild_count, user_count, last_heartbeat_at       |
| `bot_status_history` | état horodaté, purgé après 90 jours                                                       |

### 6.7 Espace personnel

| Table   | Champs principaux                                                                                        |
| ------- | -------------------------------------------------------------------------------------------------------- |
| `notes` | user_id, category_id (scope `note`), title, body_md, is_pinned ; FULLTEXT, toujours filtrées par user_id |

Au total, environ 35 tables, pivots compris. Le schéma détaillé (types, index, clés étrangères) sera produit avec les migrations en phase 3.

---

## 7. Organisation du frontend

```text
resources/js/
├── app.tsx                     point d'entrée Inertia
├── layouts/
│   ├── PortalLayout.tsx        en-tête, navigation, pied de page
│   ├── PortfolioLayout.tsx     même charte + sous-navigation portfolio
│   ├── DocsLayout.tsx          3 colonnes : arbre | contenu | sommaire
│   ├── SpaceLayout.tsx         barre latérale admin/espace
│   └── AuthLayout.tsx
├── pages/                      un dossier par rubrique (miroir des contrôleurs)
│   ├── home/ portfolio/ docs/ bot/ projects/ services/ search/
│   ├── space/ (dashboard, notes)
│   ├── admin/ (un dossier par ressource : Index, Form)
│   ├── auth/ errors/ (404, 403, 500, 503)
├── components/
│   ├── ui/                     primitives shadcn (Button, Dialog, Input…)
│   ├── content/                Card, StatusBadge, TechBadge, Prose, CodeBlock (copie), Toc, Gallery, EmptyState
│   ├── navigation/             MainNav, MobileNav, Breadcrumbs, ThemeToggle, SearchDialog
│   └── admin/                  DataTable, ResourceForm, FormField, MarkdownEditor, MediaPicker,
│                               PublishControls, SortableList, ConfirmDialog, TagInput
├── hooks/  lib/  types/        types TypeScript des props partagées
```

- **Éditeur Markdown** : CodeMirror 6 avec aperçu en direct. L'aperçu est rendu par le serveur (requête différée de 300 ms) avec le même moteur que la page publique : ce que tu prévisualises est exactement ce qui sera publié, et l'assainissement reste côté serveur.
- **Coloration du code** : Shiki chargé à la demande sur les pages qui contiennent du code, avec un bouton « Copier ».
- **Formulaires** : `useForm` d'Inertia. Les erreurs de validation Laravel s'affichent sous chaque champ, en français.
- **Graphiques** (disponibilité, temps de réponse) : Recharts, chargé seulement sur les pages qui en ont besoin.
- **Fractionnement** : chaque page est un module Vite séparé. L'admin n'est jamais téléchargée par un visiteur.

---

## 8. Intégrations externes

Principe commun : chaque intégration est activée par sa propre variable `.env`, désactivée par défaut. Les appels se font **côté serveur uniquement**, avec délai court (5 s) et résultats en cache. Si une API tombe, le portail affiche la dernière valeur connue avec sa date, ou masque le bloc. **Aucune page ne fait d'appel externe pendant son affichage** : tout passe par les tâches planifiées.

### 8.1 Bot Discord

Options étudiées :

| Option                                                       | Modifie le bot ?          | Statut en ligne          | Serveurs / utilisateurs | Verdict                                     |
| ------------------------------------------------------------ | ------------------------- | ------------------------ | ----------------------- | ------------------------------------------- |
| A. Saisie manuelle dans l'admin                              | Non                       | Non                      | Manuel                  | Repli toujours disponible                   |
| B. Laravel interroge l'API REST Discord avec le token du bot | Non                       | Non (pas exposé en REST) | Oui                     | Écarté : duplique le token, pas de statut   |
| C. Le bot expose une API HTTP                                | Oui (serveur à ouvrir)    | Oui                      | Oui                     | Écarté : un port entrant de plus sur le bot |
| **D. Heartbeat : le bot envoie son état au portail**         | **Oui, un module ajouté** | **Oui**                  | **Oui**                 | **Recommandé**                              |

Fonctionnement de l'option D :

- Nouveau module `portal` dans le bot, sur le modèle des modules existants, déclaré via le planificateur du cœur. **Inactif si `PORTAL_URL` et `PORTAL_SECRET` sont absents** : sans configuration, le bot fonctionne exactement comme aujourd'hui.
- Toutes les 60 s : `POST /api/integrations/discord/heartbeat` avec la version (`package.json`), l'heure de démarrage, le nombre de serveurs, le nombre de membres cumulé et le nombre de modules actifs.
- Au démarrage, puis une fois par jour : envoi de la liste des commandes (nom, description, module), générée depuis les définitions existantes. La page « Commandes » reste ainsi à jour sans saisie.
- Sécurité : corps signé en HMAC-SHA256 avec un secret partagé, horodatage refusé au-delà de 5 minutes (anti-rejeu), limitation de débit sur la route. Aucun token Discord ne quitte le bot.
- Le portail considère le bot « hors ligne » après 3 minutes sans heartbeat.
- L'échec d'un envoi est journalisé et ignoré : le bot ne dépend jamais du portail.
- La modification fera l'objet d'un commit séparé, documenté dans le README du bot, avec test unitaire. Elle sera faite en phase 6, après ton accord.

Patchnotes et historique : un système de patchnotes est **prévu dans le bot mais pas encore en place** (réponse du 10/12/2026). En attendant, les versions sont saisies dans l'admin, avec un premier remplissage à partir des commits réels `V3.0.0` → `V3.7.0`. Quand le système du bot existera, il enverra chaque patchnote au portail par le même canal signé que le heartbeat (`POST /api/integrations/discord/releases`). La table `bot_releases` garde un champ `source` (`manual`/`bot`) pour que les deux coexistent sans doublon (clé unique sur `version`).

### 8.2 GitHub

- API REST, token _fine-grained_ en lecture seule, stocké dans `.env`. Facultatif : sans token, les dépôts publics restent lisibles avec une limite de 60 requêtes/h.
- Synchronisation horaire de `GET /users/{toi}/repos` : **dépôts publics uniquement**. Les dépôts privés ne sont jamais récupérés, donc jamais publiés.
- Un dépôt synchronisé n'apparaît pas tout seul : tu le lies à un projet dans l'admin. Les projets sans GitHub restent possibles.
- Données récupérées : nom, description, langages, dernière activité, étoiles, URL.

### 8.3 Uptime Kuma

- **Uptime Kuma n'est pas encore installé** (réponse du 10/12/2026). Le monitoring démarre donc avec la vérification HTTP intégrée au portail. Le client Kuma sera ajouté en phase 6 seulement si Kuma est installé d'ici là ; le modèle de données le prévoit déjà (`monitoring = uptime_kuma`).
- Uptime Kuma n'a pas d'API REST officielle complète. Il propose des **pages de statut** avec deux points JSON publics : `/api/status-page/{slug}` (liste des moniteurs) et `/api/status-page/heartbeat/{slug}` (derniers battements, uptime 24 h).
- Intérêt pour la sécurité : le portail ne lit que ce que tu as choisi d'exposer sur une page de statut Kuma. Aucun accès à l'interface d'administration de Kuma.
- Dans l'admin, chaque service est lié à un identifiant de moniteur Kuma.
- Services sans Kuma : vérification HTTP simple par Laravel (code de réponse et temps), ou statut manuel.
- Ces points JSON ne sont pas une API garantie : leur format peut changer entre deux versions de Kuma. Le client sera isolé et testé, et passera en « inconnu » en cas d'erreur.

### 8.4 Ajouter une intégration plus tard

Créer un dossier dans `app/Services/Integrations/`, implémenter `IntegrationInterface`, déclarer sa tâche dans le planificateur et ajouter ses variables `.env`. Aucune autre rubrique n'est touchée.

---

## 9. Sécurité

| Exigence                       | Mise en œuvre                                                                                                                                                                                                                                      |
| ------------------------------ | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Injections SQL                 | Eloquent et requêtes paramétrées uniquement, jamais de SQL concaténé                                                                                                                                                                               |
| XSS                            | React échappe par défaut. Markdown rendu par league/commonmark avec HTML brut désactivé, liens dangereux bloqués, puis HTML Purifier. `dangerouslySetInnerHTML` réservé au composant `Prose` qui reçoit ce HTML assaini                            |
| CSRF                           | Jeton Laravel géré automatiquement par Inertia                                                                                                                                                                                                     |
| CSP et en-têtes                | Middleware : CSP avec nonce Vite, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, HSTS en production                                                                                                                                   |
| Mots de passe                  | Bcrypt/Argon2id (Laravel), règles de longueur minimale                                                                                                                                                                                             |
| Sessions                       | Cookies `Secure`, `HttpOnly`, `SameSite=Lax` ; régénération à la connexion ; expiration configurable                                                                                                                                               |
| Tentatives de connexion        | Limitation Fortify (5/min par e-mail + IP), 2FA TOTP facultative                                                                                                                                                                                   |
| Routes privées                 | Middleware `auth` + policies sur **chaque** action. Les tests vérifient qu'un invité reçoit 302/403 et un autre utilisateur 403                                                                                                                    |
| Docs privées                   | Filtrées dans la requête (scope `visibleTo`) et par policy : absentes de la recherche, du sitemap, du fil d'actualité et des listes publiques                                                                                                      |
| Notes                          | Toujours filtrées par `user_id`, policy stricte, jamais exposées hors espace privé                                                                                                                                                                 |
| Fichiers envoyés               | Liste blanche d'extensions et contrôle du type MIME réel, taille maximale, nom aléatoire, **SVG refusé** (risque XSS), images réencodées. Les fichiers privés sont sur un disque hors `public/` et servis par un contrôleur qui vérifie les droits |
| Endpoints d'intégration        | HMAC + horodatage, limitation de débit, aucune session                                                                                                                                                                                             |
| Secrets                        | `.env` uniquement. Aucune variable `VITE_*` ne contient de secret. Les props Inertia sont filtrées (jamais de modèle entier envoyé au navigateur)                                                                                                  |
| Données sensibles des services | Champs « URL publique » et « description publique » séparés. Aucun champ pour IP, ports ou URL d'admin dans les fiches publiques. L'URL de vérification reste côté serveur                                                                         |

---

## 10. SEO et performances

- **Indexation avec Inertia** : sans rendu serveur (SSR), le corps des pages est construit en JavaScript. Google l'exécute, mais pas tous les robots ni les aperçus de liens. Solution retenue : les balises `<title>`, `description`, Open Graph et `canonical` sont **rendues par Laravel dans le gabarit racine**, donc présentes dans le HTML initial. Le SSR Inertia reste possible plus tard, mais il demande un processus Node permanent, ce que tu veux éviter. Je ne l'active donc pas d'emblée.
- `sitemap.xml` généré à partir des contenus publiés et publics. `robots.txt` exclut `/admin`, `/espace` et `/connexion`. En-tête `X-Robots-Tag: noindex` sur tout l'espace privé.
- Titre et description SEO modifiables sur chaque contenu, avec repli sur les valeurs par défaut.
- Images : variantes WebP à plusieurs largeurs créées à l'envoi (intervention/image), `srcset`, `loading="lazy"`, dimensions fixées pour éviter les décalages de mise en page.
- Pagination côté serveur. Index sur slug, statut, published_at, position et les clés étrangères. Chargement anticipé des relations (pas de requêtes N+1, contrôlé en développement).
- Cache des blocs d'accueil, invalidé à la modification d'un contenu.
- Pages d'erreur 403, 404, 500 et 503 personnalisées dans la charte.

---

## 11. Difficultés techniques identifiées

| #   | Difficulté                                                                             | Réponse                                                                                                                                    |
| --- | -------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------ |
| 1   | Administration complète en React sans Filament : c'est la plus grosse charge du projet | Composants CRUD génériques (`DataTable`, `ResourceForm`) écrits une fois, réutilisés par toutes les ressources                             |
| 2   | SEO avec Inertia sans Node en production                                               | Métadonnées rendues par Laravel (§10). SSR en option ultérieure                                                                            |
| 3   | Tunnel Cloudflare : Laravel voit toutes les requêtes venir de `127.0.0.1`              | `TrustProxies` configuré et IP réelle lue dans `CF-Connecting-IP`. Sinon la limitation de connexion bloquerait tout le monde en même temps |
| 4   | Le `httpClient` du bot refuse les adresses privées                                     | Le module `portal` passe par l'URL publique (via Cloudflare), ou par un client dédié limité à l'URL configurée. À décider en phase 6       |
| 5   | Bot sur PostgreSQL, portail sur MariaDB                                                | Aucun accès croisé aux bases : uniquement le heartbeat                                                                                     |
| 6   | Format JSON d'Uptime Kuma non garanti                                                  | Client isolé, tests sur un échantillon réel, repli « inconnu »                                                                             |
| 7   | Aperçu Markdown fidèle au rendu final                                                  | Rendu unique côté serveur (§7)                                                                                                             |
| 8   | Node 20.12 trop ancien pour les versions récentes de Vite                              | Passage à Node 22 LTS recommandé                                                                                                           |
| 9   | Données Wix incomplètes ou incohérentes (dates, fichiers manquants)                    | Emplacements « à compléter » visibles dans l'admin. Rien n'est inventé                                                                     |
| 10  | Volume du projet                                                                       | Livraison rubrique par rubrique, validée à chaque étape (§13)                                                                              |

---

## 12. Questions à trancher

Réponses reçues le 10/12/2026 :

| #   | Question                                            | Réponse                                                                        |
| --- | --------------------------------------------------- | ------------------------------------------------------------------------------ |
| 1   | Dates du stage à Vichy et de la mission Broker'Info | **2023** pour les deux (corrigé au §1)                                         |
| 3   | Patchnotes du bot                                   | Prévues dans le bot, pas encore en place : saisie manuelle en attendant (§8.1) |
| 4   | Uptime Kuma                                         | Pas encore installé : vérification HTTP d'abord (§8.3)                         |
| —   | Dossier de conception                               | **Validé**, passage à la phase 2                                               |

Encore ouvertes (sans effet sur les maquettes) :

2. Intitulé de la licence HESIAS ; expériences après 2024.
3. Accord pour ajouter le module `portal` au bot (à confirmer avant la phase 6) ; lien d'invitation public du bot ?
4. Compte GitHub à afficher.
5. Passage à Node 22 LTS en local (à confirmer avant la phase 3).
6. Domaine : `mhoudin.fr` ?
7. E-mail public, LinkedIn, formulaire de contact ?
8. Pages génériques BTS conservées dans le portfolio ?

---

## 13. Suite : phases 2 à 7

| Phase | Livrable                                                                                                                                                         | Validation                               |
| ----- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------- | ---------------------------------------- |
| 2     | Identité visuelle (couleurs, typographies, composants) + maquettes desktop/mobile : accueil, portfolio, docs, bot, projets, services, connexion, tableau de bord | Choix graphiques validés avant tout code |
| 3     | Installation Laravel + starter kit React/Inertia/TS/Tailwind, MariaDB, migrations et modèles, seeders de démonstration marqués « DÉMO »                          | Projet qui démarre, tests verts          |
| 4     | Pages publiques dans l'ordre : accueil, portfolio (avec reprise Wix), docs, bot, projets, services                                                               | Une rubrique à la fois                   |
| 5     | Authentification, tableau de bord, admin de chaque rubrique, médias, notes                                                                                       | Une rubrique à la fois                   |
| 6     | Intégrations : Uptime Kuma, GitHub, puis module bot (dépôt BOT-DISCORD)                                                                                          | Chacune testée seule                     |
| 7     | Tests (fonctionnels, sécurité, permissions, responsive), optimisation, SEO, README, guide de déploiement Debian/Apache, sauvegarde, mise à jour                  | Recette finale                           |

Aucun développement ne commencera avant ta validation de ce dossier.

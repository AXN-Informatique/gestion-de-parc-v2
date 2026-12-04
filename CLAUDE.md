# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

**Projet** : starter Laravel 13 d’AXN Informatique — template de production s’appuyant sur des packages AXN propriétaires (auth, droits, médias, notifications…) ; pas de site public, la racine redirige vers l’administration. Voir `ARCHITECTURE.md` pour l’architecture détaillée et l’historique des correctifs.

**Stack** : Laravel 13 (PHP 8.4), Bootstrap 5, Livewire 3, Laravel Mix/Webpack (PAS Vite), Docker.

## Commandes

Tout s’exécute dans Docker : préfixer par `docker compose exec app`.

```bash
docker compose exec app composer install
docker compose exec app npm install
docker compose exec app npm run dev                       # compile + PurgeCSS (prod : npm run prod ; HMR : npm run hot)
docker compose exec app php artisan migrate
docker compose exec app composer dev                       # serveur + queue + pail + watch en parallèle
docker compose exec app php ./vendor/bin/pint              # formatage PHP (--test pour vérifier)
docker compose exec app php ./vendor/bin/rector process    # refactoring (--dry-run pour vérifier)
docker compose exec app composer test                      # tests (Pest 5 / PHPUnit 13)
docker compose exec app composer test:parallel             # tests en parallèle
docker compose exec app php artisan test --compact --filter=nomDuTest
```

## Architecture (détails : ARCHITECTURE.md)

- Routes hiérarchiques : `routes/web.php` (racine → `admin.dashboard`), `routes/web/admin.php` (auth + permission `access admin`), `routes/web/admin/parameters.php` (`manage parameters`), `routes/web/admin/tools.php` (rôle superadmin), `routes/static*.php` (serveurs d’images Glide).
- Contrôleurs par domaine : `app/Http/Controllers/Admin/` et `EspaceClient/` ; settings multi-onglets = un contrôleur par onglet, tous sur le service `AppSettings`.
- Services dans `app/Services/` ; breadcrumbs par fonctionnalité dans `breadcrumbs/` (diglactic/laravel-breadcrumbs).
- Les fonctionnalités viennent surtout des packages AXN (`vendor/axn/`) ; leurs vues se surchargent dans `resources/views/vendor/{package}/`.
- Assets : pipelines dans `webpack.mix.js` ; FontAwesome Pro 7 (styles Light + Brands seulement) ; images à la volée via Glide (`php artisan glide:key-generate`).
- SASS : deux entrées — `resources/sass/admin/app.scss` (back-office, thème Horizon dans `resources/sass/admin/horizon/`) et `resources/sass/espace-client/app.scss` (espace client, chaîne d’origine isolée) ; détails dans ARCHITECTURE.md, section « Thème Horizon ».
- Thèmes utilisateur (back-office) : tokens `--hz-*` dans `resources/sass/admin/horizon/_themes.scss`, pas de couleur SASS dans `horizon/components/` ; ajouter un thème = case de `App\Enums\AdminTheme` + entrée de `$hz-themes` + test de synchro (ARCHITECTURE.md, section « Thèmes utilisateur ») ; l’espace client reste hors thèmes ; `resources/views/vendor/sb-admin/layout.blade.php` est à comparer au package à chaque montée de `axn/laravel-sb-admin`.
- Localisation : français par défaut ; traductions Laravel maintenues par `laravel-lang/common` (script `lang:update` au composer update).

## Conventions bloquantes

- **AppSettings multi-onglets** : les champs sont pilotés par les const `SIMPLE_FIELDS`/`PHONE_FIELDS` de `app/Services/Settings/AppSettings.php`. Pour ajouter un champ : partial de vue + règle dans `AppSettingsRequest` + clé dans la const appropriée. Jamais de `$request->input()` en masse (efface les données des autres onglets). Détail : ARCHITECTURE.md, section « Services et Logique Métier ».
- **Échappement HTML** : toute valeur dynamique injectée dans une chaîne rendue en `{!! !!}` passe par `e()` au moment de l’assemblage. Détail : ARCHITECTURE.md, section « Middleware Personnalisés ».
- **Laravel Mix, pas Vite** : ne jamais utiliser de commandes Vite.
- **Groupes de champs (`.input-group`)** : champ et addons (`.input-group-text`, bouton) doivent rester soudés, sans arrondi ni espace entre eux. `has-validation` uniquement si le `.invalid-feedback` est présent dans le groupe : avec un `@error`, la poser sous condition (`@class(['input-group', 'has-validation' => $errors->has('champ')])`), jamais en dur, sinon Bootstrap garde l’arrondi du champ et le détache de son addon. Aucun enfant masqué dans le groupe (`d-none` responsive, `wire:loading`, `x-show`) : resté dernier enfant, il décolle le champ ; changer le contenu de l’addon plutôt que l’addon lui-même. Vérifier le rendu (champ + addon d’un seul bloc), avec et sans erreur, à toutes les largeurs. Garde-fou : `tests/Unit/InputGroupTest.php`.
- **PurgeCSS** : classes CSS manquantes en prod → vérifier la safelist de `purgecss.config.js`.
- **Headers de sécurité** : middlewares globaux dans `bootstrap/app.php` ; la CSP est volontairement absente (audit préalable requis) — détail : ARCHITECTURE.md.
- **Middlewares d’auth** : toute route authentifiée utilise le groupe `axn-auth` (défini dans `bootstrap/app.php` : auth + 2FA TOTP/mail + changement de mot de passe obligatoire) — jamais `auth` seul. Multi-guard : définir `axn-auth-<guard>` et surcharger la config des packages. Vérification : `php artisan users-access:audit-middlewares` (users-access ≥ 27.0). Détail : ARCHITECTURE.md.

## Tests

**Stack** : Pest 5 (syntaxe fonctionnelle `it()`/`expect()`) sur PHPUnit 13. Créer un test : `php artisan make:test --pest NomDuTest` (`--unit` pour `tests/Unit`).

- **Base de données** : MySQL dédiée `gestion-parc-v2_testing`, à créer une fois. Configurée dans `phpunit.xml`, pas dans `.env`. Choix assumé plutôt que SQLite : les migrations du starter (rôles, permissions, schéma métier) s’appuient sur des spécificités MySQL. Le mode parallèle crée ses propres bases `gestion-parc-v2_testing_test_N`.
- **`tests/Pest.php`** : applique `RefreshDatabase` au dossier `Feature` et expose les helpers `actingAsUserWith([...permissions])` et `actingAsSuperAdmin()`. Les tests `Unit` tournent sans base ni conteneur.
- **`database/factories/UserFactory.php`** : factory applicative, avec les états `mustChangePassword()`, `superAdmin()`, `unverified()`, `trashed()`. Elle remplace celle du package users-access, non autochargeable et volontairement aléatoire (tests instables).
- **Tests d’architecture** : `tests/Unit/ArchTest.php` verrouille `declare(strict_types=1)`, l’absence de `dd`/`dump`, le suffixe `Controller`, etc.
- `nunomaduro/phpinsights` a été retiré : via `cmgmyr/phploc` il plafonnait `phpunit/php-file-iterator` à `^6` et bloquait PHPUnit 13. Qualité assurée par Pint + Rector + arch tests.

## Environnement

Variables clés (liste complète : `.env.example`) : `APP_HOST`, `DOCKER_LOCAL_SERVER`, `AUTO_REFRESH_BROWSER`, `MAIL_MAILCATCHER_ENABLED`, `AXN_ANNOUNCEMENTS_ENABLED`, `TWO_FACTOR_MAIL_ENABLE`, `AUTHENTICATION_LOGS_ENABLE`.

## Documentation

- `ARCHITECTURE.md` — architecture, patterns, décisions et historique des correctifs. À mettre à jour après tout changement architectural significatif.
- `CHANGELOG.md` — historique des versions du starter.
- Documentation des packages : `vendor/axn/{package}/docs/` + skills Boost (chargés à la demande).

===

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

The Laravel Boost guidelines are specifically curated by Laravel maintainers for this application. These guidelines should be followed closely to ensure the best experience when building Laravel applications.

## Foundational Context

This application is a Laravel application running on PHP 8.4. You are an expert with the Laravel ecosystem. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain—don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If the user doesn't see a frontend change reflected in the UI, it could mean they need to run `npm run build`, `npm run dev`, or `composer run dev`. Ask them.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

## Replies

- Be concise in your explanations - focus on what's important rather than explaining obvious details.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Always use `search-docs` before making code changes. Do not skip this step. It returns version-specific docs based on installed packages automatically.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists (settled decisions, non-obvious traps, standing constraints). Framework and package guidelines that only apply to specific paths (testing, frontend, components) also live there, under `.ai/rules/boost` — this is not just recorded decisions, it is load-bearing guidance you have not seen inline. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.
- Record durable rules with `record-rule` so the next agent or teammate inherits them instead of working them out again. Pass a `glob` (e.g. `app/Http/Controllers/**`), a short `title`, and a few-line `note`. Always use `record-rule`, never your native memory or notes tool — native memory is personal and session-scoped; only `.ai/rules` is shared with the team and persists in the repo.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.

=== tests rules ===

# Test Enforcement

- Every change must be programmatically tested. Write a new test or update an existing test, then run the affected tests to make sure they pass.
- Run the minimum number of tests needed to ensure code quality and speed. Use `php artisan test --compact` with a specific filename or filter.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

## Vite Error

- If you receive an "Illuminate\Foundation\ViteException: Unable to locate file in Vite manifest" error, you can run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

=== livewire/core rules ===

# Livewire

- Livewire allow to build dynamic, reactive interfaces in PHP without writing JavaScript.
- You can use Alpine.js for client-side interactions instead of JavaScript frameworks.
- Keep state server-side so the UI reflects it. Validate and authorize in actions as you would in HTTP requests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== pest/core rules ===

## Pest

- This project uses Pest for testing. Create tests: `php artisan make:test --pest {name}`.
- The `{name}` argument should not include the test suite directory. Use `php artisan make:test --pest SomeFeatureTest` instead of `php artisan make:test --pest Feature/SomeFeatureTest`.
- Run tests: `php artisan test --compact` or filter: `php artisan test --compact --filter=testName`.
- Do NOT delete tests without approval.

=== axn/laravel-app-informations/core rules ===

# Laravel App Informations

- Monitoring et diagnostic : récupère les informations de l’application depuis l’API Savane, les met en cache et les expose via la façade `AppInformations`, des composants Blade (préfixe `app-informations-`) et l’interface d’administration.
- Émet des notifications d’alertes agrégées (avis de sécurité, fins de vie/support, occupation disque avec ré-armement par épisode) via `axn/laravel-user-notifications`.
- IMPORTANT: Activate `app-informations-development` skill for facade methods, Blade cards, commands, scheduler macros, permissions and alert notifications.

=== axn/laravel-authentication-logs/core rules ===

# Laravel Authentication Logs

- Logs user authentication events (login, logout, failed attempts) and notifies on new-device login: add the `AuthenticationLoggable` trait and `AuthenticationLoggableContract` interface to the User model.
- Purge via `php artisan authentication-logs:prune` or the `$schedule->purgeAuthenticationLogs()` macro.
- See the package's `docs/` directory for the full API reference and customization overrides.

=== axn/laravel-axn-announcements/core rules ===

# AXN Announcements

- Récupère et met en cache (30 min) les annonces de la plateforme Savane ; affichage via `<x-axn-announcements-alerts />` ou la façade `AxnAnnouncements::get()` (collection de DTOs readonly, vide si `axn-announcements.enabled` est `false`).
- SÉCURITÉ : `content_html` contient du HTML pré-assaini — toujours le rendre avec `{!! !!}`, jamais `{{ }}`.
- Voir le dossier `docs/` du package pour la configuration, les thèmes et les variables d’environnement.

=== axn/laravel-axn-deployment-info-sender/core rules ===

# AXN Deployment Info Sender

- Sends deployment information (version, composer.lock, changelog) to the Savane platform via `php artisan axn-deployment-info-sender:send`, to be placed at the end of the deployment script; requires `AXN_DEPLOYMENT_INFO_SENDER_ENABLED=true` and `AXN_PROJECTS_TOKEN`.
- See the package's `docs/` directory for details.

=== axn/laravel-changelog/core rules ===

# axn/laravel-changelog

- Lit un fichier `CHANGELOG.md` et l’affiche en HTML via un pipeline de converters configurables (cache, validation, thèmes, permissions Spatie).
- L’ordre des converters est critique : `WRAP_VERSIONS` avant `FORMAT_VERSION_DATES`, `EXTRACT_TOC` en dernier ; la config ne fusionne qu’au premier niveau ; les pattern replacements sont désactivés par défaut (risque XSS).
- `changelog:validate` applique 5 règles (cohérence avec le fichier `version`, unicité, ordre décroissant, format des sections, entrées vides) ; options `--strict` / `--json`, configuration dans le bloc `validation` (`version_filepath`, `recent_sections_count`, `severities`).
- IMPORTANT: Activate `laravel-changelog` skill for detailed usage patterns and examples.

=== axn/laravel-components/core rules ===

# Laravel Components

- Developer annotation Blade components: `<x-wip>`, `<x-todo>`, `<x-fixme>`, `<x-deprecated>`, `<x-hack>`; issue refs like `#12345` become links to the configured tracker.
- IMPORTANT: Activate `dev-annotations` skill for detailed usage patterns and examples.

=== axn/laravel-database-extension/core rules ===

# Laravel Database Extension

- Extends Eloquent/Query Builder: `joinRel()`/`leftJoinRel()`/`rightJoinRel()` (joins from relationship definitions), `whereHasIn()`, `whereLike()`, `orderByNatural()`, extended `SoftDeletes` with `withoutTrashedExcept($id)`.
- IMPORTANT: Activate `database-extension-development` skill for supported relationships, usage patterns and examples.

=== axn/laravel-eloquent-authorable/core rules ===

# Eloquent Authorable

- Automatically fills `created_by`/`updated_by` on Eloquent models (like Laravel timestamps): add `Axn\EloquentAuthorable\AuthorableTrait`, configure per-model via the `$authorable` property, use the `addAuthorableColumns()` Blueprint macro in migrations.
- See the package's `docs/` directory for configuration and the `createdBy()`/`updatedBy()` relationships.

=== axn/laravel-glide/core rules ===

# Laravel Glide

- On-demand image manipulation (league/glide) with multi-server support and signed URLs: `Glide::url($path, $params)`, `Glide::imageResponse()`, `Glide::server('name')`; generate the signing key with `php artisan glide:key-generate`.
- Configuration is split between `config/glide.php` (general) and `config/glide_servers/*.php` (per server).
- See the package's `docs/` directory for details.

=== axn/laravel-medialibrary-helpers/core rules ===

# laravel-medialibrary-helpers

- Helpers de gestion des médias (bannières, images mises en avant, images, fichiers) sur les modèles Eloquent : encapsule `spatie/laravel-medialibrary` avec des components Blade Bootstrap (`x-media-library-helpers-*`, managers admin + display frontend) et un support multilingue.
- IMPORTANT: Activate `medialibrary-helpers` skill for detailed usage patterns and examples.

=== axn/laravel-multilingual-helpers/core rules ===

# laravel-multilingual-helpers

- Utilitaires multilingues (fonctionne avec `spatie/laravel-translatable`) : helpers `languages()`, `default_language()`, `current_language()`, `localized_route*()`, règles de validation multilingues, middlewares `Localized`/`Locale`.
- IMPORTANT: Activate `multilingual-helpers` skill for detailed usage patterns, routes, validation rules and examples.

=== axn/laravel-notifier/core rules ===

# Laravel Notifier

- Unified flash/instant alert messages: `notify()->success('...')` (next request) / `notify()->nowSuccess('...')` (current request); display with `<x-notify />`; four types (`info`, `success`, `warning`, `error`) and independent stacks.
- SECURITY: always escape user data with `e()` in messages to prevent XSS.
- IMPORTANT: Activate `notifier-usage` skill for detailed usage patterns, component attributes and template customization.

=== axn/laravel-sb-admin/core rules ===

# axn/laravel-sb-admin

- Interface d’administration SB Admin pour Laravel : layouts `sb-admin::layout` / `layout-auth` / `layout-error`, composants CSS Bootstrap 5 et stacks Blade, sans configuration requise.
- Livewire est bootstrappé nativement dans les layouts — ne pas ré-ajouter `@@livewireStyles` / `@@livewireScripts` côté application (doublons) ; le topnav inclut par défaut le dropdown `user-notifications` (surcharger le partial pour le désactiver).
- IMPORTANT: Activate `sb-admin` skill for layouts, stacks, CSS components and SASS variables.

=== axn/laravel-search-helpers/core rules ===

# Laravel Search Helpers

- Search, filtering, sorting and pagination utilities for model listings: extend the abstract `Listing` class (implement `applySimpleSearch()` / `applyAdvancedSearch()`), render with `<x-search-helpers::*>` components and the `@@highlightSearch` directive.
- IMPORTANT: Activate `search-helpers-development` skill for detailed usage patterns and examples.

=== axn/laravel-user-notifications/core rules ===

# Laravel User Notifications

- Inbox de notifications par utilisateur basée sur le canal `database` natif (table `notifications` standard) : dropdown Livewire pour la topnav, page d’index, préférences par utilisateur et par canal (database/mail), envoi unique par sujet ou clé d’idempotence.
- Convention de rendu : clés `data['title','message','level','icon','url']` ; rendu personnalisé via le contrat `RenderableNotification`.
- Deux thèmes (`sb-admin`, `bootstrap-4-admin-lte-3`) : quand on modifie une vue du package, mettre à jour les deux.
- IMPORTANT: Activate `user-notifications-development` skill for contracts, preferences, variants, visibility, mail channel, idempotence, scaffolding and pruning.

=== axn/laravel-users-access/core rules ===

# laravel-users-access

- Gestion complète des utilisateurs et de leurs accès : authentification (pattern Pipeline + Steps), 2FA email/TOTP, rôles/permissions Spatie, super-administrateur, emprunt d’identité, avatars, tokens Sanctum, profil en onglets extensible.
- Les middlewares (`superadmin`, `two-factor-totp`, `two-factor-mail`, `check-user-must-change-password`) sont à enregistrer par l’application ; `two-factor-totp` se place avant `two-factor-mail`.
- IMPORTANT: Activate `users-access-development` skill for helpers, Blade components, view hooks, events, profile tabs and extension points.

=== axn/livewire-upload-handler/core rules ===

# Livewire Upload Handler

- File upload handler for Livewire 3 with chunked uploads, Glide image previews and Spatie Media Library integration; components `upload-handler.item|group|media-item|media-group`, dropzone wrapper, scaffold via `php artisan make:upload-handler DocumentUpload`.
- IMPORTANT: Activate `upload-handler` skill for component properties, events and extension examples.

=== axn/mailcatcher-for-laravel/core rules ===

# Mailcatcher for Laravel

- Intercepts all outgoing emails when `MAIL_MAILCATCHER_ENABLED=true`, stores them in database and exposes a web UI at `/{url_prefix}` (default `/mail-sandbox`, protected by `auth.basic`); routes/URIs can be excluded via `except_routes`/`except_uris`.
- IMPORTANT: Activate `mailcatcher-development` skill for routes, model structure and test data generation.

=== axn/start-end-artisan-command-helpers/core rules ===

# Start End Artisan Command Helpers

- `StartEndCommandTrait` frames Artisan commands with titles and resource usage (duration, memory, SQL queries): call `$this->start()` / `$this->end()` in `handle()`; never nest multiple start/end pairs.
- `withQueriesLogs()` keeps every query in memory until the end of the command — avoid on commands running very many queries; call it (and `withoutQueriesCount()`) **before** `start()`.
- See the package's `docs/` directory for partial helpers and `LOG_ARTISAN_COMMAND_CHANNEL`.

=== axn/tool-kit-for-laravel/core rules ===

# Tool Kit for Laravel

- Boîte à outils Laravel : helpers texte (`nl_to_br()`, `str_html()`…), nombres/formats (`number_formatted()`, `human_readable_bytes_size_si()`…), divers (`carbon()`, `mime_type_to_fa7_class()`…), directives Blade `@@nltobr`/`@@nltop`, composant `<x-required-field-marker />`, enums `AppEnv`/`BytesConvention`/`Civilities`.
- Chaque helper est protégé par `function_exists()` : l’application peut les surcharger ; les helpers de formatage utilisent la locale courante.
- Voir le dossier `docs/` du package pour la liste complète des helpers.

=== forxer/blade-ui-kit-bootstrap/core rules ===

# blade-ui-kit-bootstrap

- Blade components styled with Bootstrap 4/5 (forms, inputs, buttons, modals, alerts, badges); auto-handles CSRF, method spoofing, validation state and old values.
- SECURITY: content attributes (`title`, `text`, `confirm`, `startContent`, `endContent`, `content`) are rendered raw to allow HTML — always escape untrusted data yourself with `e()`.
- IMPORTANT: Activate `blade-ui-kit-bootstrap` skill for the component list, extension patterns, config keys and IDE metadata.

=== spatie/laravel-medialibrary/core rules ===

## Media Library

- `spatie/laravel-medialibrary` associates files with Eloquent models, with support for collections, conversions, and responsive images.
- Always activate the `medialibrary-development` skill when working with media uploads, conversions, collections, responsive images, or any code that uses the `HasMedia` interface or `InteractsWithMedia` trait.

=== axn/laravel-crud-generator/core rules ===

# CRUD Generator

- Generates complete CRUD file sets (controllers, views, routes, listings, requests, breadcrumbs, translations) from themed stub templates via a web interface (default `/admin/outils/generateur-crud`).
- Stubs use a dedicated syntax (`{{$ var $}}`, `#if/#endif`) and each theme is described by a `theme.php` manifest; published stubs in `resources/stubs/vendor/crud-generator/` take priority over package ones.
- IMPORTANT: Activate `crud-generation` skill for the manifest format, placeholder list, stub syntax and customization patterns.

=== axn/laravel-models-scanner/core rules ===

# Models Scanner

- Development-only debug page at `/_models` comparing Eloquent model relationships with the database schema (default connection only); the route is registered only when `app()->isLocal()` — unreachable in staging/production.
- See the package's `docs/` directory for discovery, detection and filtering details.

</laravel-boost-guidelines>

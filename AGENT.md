# Opdracht: Laravel Filesystem-Only Filebox Package

Bouw een eenvoudig, herbruikbaar Laravel 13 package (zonder database) voor het beheren van mappen en bestanden, gericht op niet-technische gebruikers.

## Harde eisen & grenzen
- **Geen database:** Geen migrations, geen Eloquent models, geen DB-afhankelijkheden. Alles draait op een Laravel `Storage` disk.
- **Geen afhankelijkheid van andere packages.
- **Alles-of-niets toegang:** Gebruik één configureerbare Gate (`config('filebox.gate', 'filebox.access')`). Elke route/actie autoriseert met deze Gate.
- **Configureerbare opslag:** `disk` (standaard `local`) en `root` (configureerbare submap/directory) via config.
- **Automatisch opschonen:** Artisan command `filebox:prune` dat bestanden verwijdert ouder dan `retention_days` (standaard `100`) op basis van `lastModified()`. Ondersteun `--dry-run`. Laat de root-map altijd bestaan.
- **Veiligheid:** Strikte pad-normalisatie en path-traversal preventie (`..`, null-bytes, buiten `root` blijven). Bestandsnamen leesbaar houden maar gevaarlijke tekens opschonen.

## Frontend / UI (Vue + Inertia + Tailwind)
- De package mag geen eigen Node/Vite build-pipeline vereisen.
- Voorzie routes/controllers die Inertia-props (of optioneel JSON) leveren, configureerbaar via `config('filebox.response_mode', 'inertia')`.
- Lever een publishable stub voor de UI-pagina (Tailwind) met één overzichtsscherm, kruimelpad, upload met voortgang, download via directe link en bevestiging bij verwijderen.
- Gebruik geen framework-specifieke PHP-packages behalve `inertiajs/inertia-laravel` (indien ingeschakeld).

## Functionaliteit (MVP)
- Mappen weergeven en nieuwe mappen aanmaken.
- Bestanden uploaden (enkel en meerdere) met vriendelijke foutmeldingen (bijv. te groot).
- Bestanden downloaden met behoud van originele bestandsnaam (streaming via Storage).
- Bestanden (en optioneel lege/bevestigde mappen) verwijderen.
- Eenvoudige UI (Vue + Ineria + Tailwind, passend bij een standaard Laravel-app) voor digibete gebruikers:
    - Één overzichtsscherm met mappen en bestanden.
    - Duidelijke "Terug"-knop en kruimelpad.
    - Grote uploadknop / drag-and-drop.
    - Geen technische termen (geen MIME-codes, hashes, TTL of stacktraces).
    - Duidelijke melding bij dubbele bestandsnaam (bijv. automatisch nummeren of expliciete bevestiging).

## Package-opzet & kwaliteit
- Volg de standaard Laravel package-structuur (`src/`, `config/`, `routes/`, `resources/views/`, `tests/`).
- ServiceProvider met `publishable` config en views, plus configureerbare route-prefix en middleware (standaard `['web', 'auth']`).
- Schrijf Pest tests voor feature- en unit-tests voor: Gate-blokkade, upload/download, map aanmaken, path traversal, en `filebox:prune` (inclusief `--dry-run`).

## Werkwijze voor de agent
1. Maak eerst een kort plan met bestandsnamen en verantwoordelijkheden.
2. Bouw de core/service-laag (padvalidatie, storage-operaties, prune-logic) vóór controllers en views.
3. Draai de testsuite en rapporteer eventuele aannames of openstaande keuzes.
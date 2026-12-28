# Laravel Filebox

A filesystem-only file manager for Laravel 13. It has no database tables and stores all data on a configured Laravel filesystem disk.

## Installation

Install the package through Composer, publish its configuration and Vue page, and optionally install Inertia for the default UI response:

```sh
php artisan vendor:publish --tag=filebox-config
php artisan vendor:publish --tag=filebox-ui
composer require inertiajs/inertia-laravel
```

The published page is `resources/js/Pages/Filebox/Index.vue`. It uses the host application's existing Vue, Inertia and Tailwind setup; this package does not provide a Node or Vite build.

Define the single access Gate in the host application:

```php
Gate::define('filebox.access', fn ($user) => $user !== null);
```

The default routes use the `web` and `auth` middleware at `/filebox`. Configure the disk, storage root, Gate, response mode, route prefix, and middleware in `config/filebox.php`. Set `response_mode` to `json` to use JSON responses without Inertia.

## Storage cleanup

Set `retention_days` to the desired age limit and schedule the command using Laravel's scheduler:

```php
Schedule::command('filebox:prune')->daily();
```

Use `php artisan filebox:prune --dry-run` to list expired files without deleting them. The configured root directory is never removed.

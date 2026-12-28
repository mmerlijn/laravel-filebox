<?php

namespace Mmerlijn\Filebox;

use Illuminate\Support\ServiceProvider;
use Mmerlijn\Filebox\Console\PruneCommand;

class FileboxServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/filebox.php', 'filebox');
        $this->app->singleton(FileboxManager::class);
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');

        $this->publishes([
            __DIR__.'/../config/filebox.php' => config_path('filebox.php'),
        ], 'filebox-config');

        $this->publishes([
            __DIR__.'/../resources/js/Pages/Filebox/Index.vue' => resource_path('js/Pages/Filebox/Index.vue'),
        ], 'filebox-ui');

        if ($this->app->runningInConsole()) {
            $this->commands([PruneCommand::class]);
        }
    }
}

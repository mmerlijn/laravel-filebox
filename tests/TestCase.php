<?php

namespace Mmerlijn\Filebox\Tests;

use Mmerlijn\Filebox\FileboxServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [FileboxServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('filebox.disk', 'local');
        $app['config']->set('filebox.root', 'filebox-tests');
        $app['config']->set('filebox.gate', 'filebox.access');
        $app['config']->set('filebox.response_mode', 'json');
        $app['config']->set('filebox.route_prefix', 'filebox');
        $app['config']->set('filebox.route_middleware', []);
        $app['config']->set('filebox.retention_days', 100);
        $app['config']->set('filesystems.disks.local.root', storage_path('framework/testing/disks/local'));
    }
}

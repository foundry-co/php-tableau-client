<?php

declare(strict_types=1);

namespace FoundryCo\TableauApi\Laravel;

use FoundryCo\TableauApi\Config\TableauConfig;
use FoundryCo\TableauApi\TableauClient;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

/**
 * Optional Laravel integration. Registering this provider binds a singleton
 * TableauClient configured from config/tableau.php (or the TABLEAU_* env
 * vars), and publishes that config file for customization.
 */
final class TableauServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../../config/tableau.php', 'tableau');

        $this->app->singleton(TableauClient::class, static function (Application $app) {
            $config = TableauConfig::fromArray($app['config']->get('tableau', []));

            return new TableauClient($config);
        });

        $this->app->alias(TableauClient::class, 'tableau');
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../../config/tableau.php' => $this->app->configPath('tableau.php'),
            ], 'tableau-config');
        }
    }

    public function provides(): array
    {
        return [TableauClient::class, 'tableau'];
    }
}

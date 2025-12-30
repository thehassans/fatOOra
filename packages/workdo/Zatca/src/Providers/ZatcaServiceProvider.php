<?php

namespace Workdo\Zatca\Providers;

use Illuminate\Support\ServiceProvider;
use Workdo\Zatca\Providers\EventServiceProvider;
use Workdo\Zatca\Providers\RouteServiceProvider;
use Workdo\Zatca\Console\InstallZatcaCommand;

class ZatcaServiceProvider extends ServiceProvider
{

    protected $moduleName = 'Zatca';
    protected $moduleNameLower = 'zatca';

    protected $commands = [
        InstallZatcaCommand::class,
    ];

    public function register()
    {
        $this->app->register(RouteServiceProvider::class);
        $this->app->register(EventServiceProvider::class);
        $this->commands($this->commands);
    }

    public function boot()
    {
        $this->loadRoutesFrom(__DIR__ . '/../Routes/web.php');
        $this->loadViewsFrom(__DIR__ . '/../Resources/views', 'zatca');
        $this->loadMigrationsFrom(__DIR__ . '/../Database/Migrations');
        $this->registerTranslations();
    }

    /**
     * Register translations.
     *
     * @return void
     */
    public function registerTranslations()
    {
        $langPath = resource_path('lang/modules/' . $this->moduleNameLower);

        if (is_dir($langPath)) {
            $this->loadTranslationsFrom($langPath, $this->moduleNameLower);
            $this->loadJsonTranslationsFrom($langPath);
        } else {
            $this->loadTranslationsFrom(__DIR__.'/../Resources/lang', $this->moduleNameLower);
            $this->loadJsonTranslationsFrom(__DIR__.'/../Resources/lang');
        }
    }
}
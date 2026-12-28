<?php

declare(strict_types=1);

namespace Atendwa\MpesaArtisan;

use Atendwa\MpesaArtisan\Commands\InstallMpesaArtisan;
use Atendwa\MpesaArtisan\Core\IPWhitelist;
use Atendwa\MpesaArtisan\Core\ValidateDriver;
use Atendwa\MpesaArtisan\Facades\Daraja;
use Atendwa\MpesaArtisan\Http\Middleware\AllowWhitelistedMpesaIps;
use Atendwa\MpesaArtisan\Support\ParseResponse;
use Atendwa\MpesaArtisan\Support\SanitisePhoneNumber;
use Illuminate\Foundation\AliasLoader;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Router;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

class MpesaArtisanServiceProvider extends ServiceProvider
{
    /**
     * @throws RuntimeException
     */
    public function boot(): void
    {
        app(Router::class)->aliasMiddleware(
            'mpesa-whitelist',
            AllowWhitelistedMpesaIps::class
        );

        Route::macro('callback', fn (string $uri, array|string|callable|null $action) => Route::post($uri, $action)
            ->middleware('mpesa-whitelist')
            ->withoutMiddleware(array_filter(
                [VerifyCsrfToken::class, PreventRequestForgery::class],
                class_exists(...)
            )));

        if ($this->app->runningInConsole()) {
            $this->registerConsoleAssets();
        }
    }

    public function register(): void
    {
        $directoryPath = __DIR__ . '/../config/directory.php';
        $this->mergeConfigFrom($directoryPath, 'directory');
        $this->mergeConfigFrom(__DIR__ . '/../config/mpesa.php', 'mpesa');
        $this->addMissingEndpoints();

        app()->singleton(
            SanitisePhoneNumber::class,
            fn (): SanitisePhoneNumber => new SanitisePhoneNumber
        );

        app()->singleton(ValidateDriver::class, fn (): ValidateDriver => new ValidateDriver);
        app()->singleton(ParseResponse::class, fn (): ParseResponse => new ParseResponse);
        app()->singleton(IPWhitelist::class, fn (): IPWhitelist => new IPWhitelist);

        $loader = AliasLoader::getInstance();
        $loader->alias('Daraja', Daraja::class);
    }

    private function addMissingEndpoints(): void
    {
        if ($this->app->configurationIsCached()) {
            return;
        }

        $defaults = Arr::array((array) require __DIR__ . '/../config/mpesa.php', 'endpoints');

        Config::set('mpesa.endpoints', [...$defaults, ...(array) Config::get('mpesa.endpoints')]);
    }

    private function registerConsoleAssets(): void
    {
        $this->commands(InstallMpesaArtisan::class);

        $directoryPath = config_path('directory.php');
        $mpesaPath = config_path('mpesa.php');
        $this->publishes([
            __DIR__ . '/../config/directory.php' => $directoryPath,
            __DIR__ . '/../config/mpesa.php' => $mpesaPath,
        ], 'config');
    }
}

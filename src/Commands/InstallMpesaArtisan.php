<?php

declare(strict_types=1);

namespace Atendwa\MpesaArtisan\Commands;

use Atendwa\MpesaArtisan\MpesaArtisanServiceProvider;
use Illuminate\Console\Command;

class InstallMpesaArtisan extends Command
{
    protected $signature = 'mpesa-artisan:install {--force : Replace the config files you already have}';

    protected $description = 'Publish the config files of Mpesa Artisan.';

    public function handle(): void
    {
        $this->call('vendor:publish', [
            '--provider' => MpesaArtisanServiceProvider::class,
            '--force' => $this->option('force'),
            '--tag' => 'config',
        ]);
    }
}

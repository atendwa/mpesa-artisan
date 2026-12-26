<?php

declare(strict_types=1);

use Atendwa\MpesaArtisan\MpesaArtisanServiceProvider;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

beforeEach(function (): void {
    $this->folder = sys_get_temp_dir() . '/mpesa-config-' . uniqid();
    File::ensureDirectoryExists($this->folder);
    app()->useConfigPath($this->folder);
    app()->register(MpesaArtisanServiceProvider::class, force: true);
});

afterEach(fn () => File::deleteDirectory($this->folder));

it('publishes the config, and keeps a file that is there already', function (): void {
    File::put($this->folder . '/mpesa.php', 'mine');

    expect(Artisan::call('mpesa-artisan:install'))->toBe(0)
        ->and(File::get($this->folder . '/mpesa.php'))->toBe('mine')
        ->and(File::exists($this->folder . '/directory.php'))->toBeTrue();
});

it('replaces the config when that is asked for', function (): void {
    File::put($this->folder . '/mpesa.php', 'mine');

    expect(Artisan::call('mpesa-artisan:install', ['--force' => true]))->toBe(0)
        ->and(File::get($this->folder . '/mpesa.php'))->toContain('MPESA_ENVIRONMENT');
});

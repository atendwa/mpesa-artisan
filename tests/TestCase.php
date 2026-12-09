<?php

namespace Atendwa\MpesaArtisan\Tests;

use Atendwa\MpesaArtisan\MpesaArtisanServiceProvider;
use Illuminate\Testing\PendingCommand;
use LogicException;
use Orchestra\Testbench\TestCase as Orchestra;

class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();
    }

    public function getEnvironmentSetUp($app): void {}

    /**
     * @param  array<array-key, mixed>  $parameters
     *
     * @throws LogicException
     */
    public function artisan($command, $parameters = []): PendingCommand
    {
        $pending = parent::artisan($command, $parameters);

        return $pending instanceof PendingCommand ? $pending : throw new LogicException('Expected a pending command.');
    }

    protected function getPackageProviders($app): array
    {
        return [
            MpesaArtisanServiceProvider::class,
        ];
    }
}

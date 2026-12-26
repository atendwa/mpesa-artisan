<?php

declare(strict_types=1);

namespace Atendwa\MpesaArtisan\Concerns\Core;

use Exception;
use Illuminate\Support\Facades\Config;
use Throwable;

trait Driver
{
    protected string $driverKey = '';

    /**
     * @var array<array-key, mixed>
     */
    protected array $driver;

    protected bool $useConsumerKeyPair = true;

    /**
     * @throws Throwable
     */
    public function driver(string $value): self
    {
        $this->driverKey = $value;
        $this->loadDriver();

        return $this;
    }

    public function useConsumerKeyPair(bool $value): self
    {
        $this->useConsumerKeyPair = $value;

        return $this;
    }

    /**
     * @throws Throwable
     */
    protected function loadDriver(): void
    {
        $this->driverKey = filled($this->driverKey) ? $this->driverKey : default_mpesa_driver();

        $driver = Config::get('mpesa.drivers.' . $this->driverKey);

        throw_if(! is_array($driver), new Exception('Driver not found!'));

        $this->driver = $driver;
    }

    /**
     * @throws Throwable
     */
    protected function setting(string $key): string
    {
        validate_driver($this->driver);

        $value = data_get($this->driver, $key);

        return is_scalar($value) ? (string) $value : '';
    }
}

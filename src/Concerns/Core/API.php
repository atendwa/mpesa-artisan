<?php

declare(strict_types=1);

namespace Atendwa\MpesaArtisan\Concerns\Core;

use Atendwa\MpesaArtisan\Core\DarajaClient;
use Atendwa\MpesaArtisan\Support\API\Password;
use Atendwa\MpesaArtisan\Support\API\SecurityCredential;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;

trait API
{
    use Driver;

    protected string $base = ' field is required.';

    protected DarajaClient $darajaClient;

    /**
     * @var Collection<int, array<string, mixed>>
     */
    protected Collection $payload;

    protected string $endpoint;

    protected string $timestamp = '';

    /**
     * @return Collection<array-key, mixed>
     *
     * @throws ConnectionException
     * @throws Throwable
     */
    public function post(): Collection
    {
        $this->darajaClient = new DarajaClient;
        $this->payload = new Collection;
        $this->loadDriver();

        $this->preload();
        $this->fillPayload();
        $this->validatePayload($this->required);

        return $this->postRequest();
    }

    abstract protected function endpoint(): string;

    abstract protected function preload(): void;

    abstract protected function fillPayload(): void;

    /**
     * @throws Throwable
     */
    protected function password(): void
    {
        $password = (new Password)->driver($this->driverKey)
            ->useConsumerKeyPair($this->useConsumerKeyPair);

        $this->payload->push(['Password' => $password->generate($this->timestamp ?: null)]);
    }

    /**
     * @throws InvalidFormatException
     */
    protected function timestamp(): void
    {
        $this->timestamp = fetch_timestamp();
        $this->payload->push(['Timestamp' => $this->timestamp]);
    }

    /**
     * @return Collection<array-key, mixed>
     *
     * @throws Throwable
     * @throws ConnectionException
     */
    protected function postRequest(): Collection
    {
        return $this->darajaClient->driver($this->driverKey)
            ->payload($this->fields())
            ->useConsumerKeyPair($this->useConsumerKeyPair)
            ->endpoint($this->endpoint())
            ->initiate();
    }

    /**
     * @throws Throwable
     */
    protected function securityCredential(): void
    {
        $this->payload->push(['SecurityCredential' => (new SecurityCredential)->driver($this->driverKey)->generate()]);
    }

    /**
     * @param  list<string>  $keys
     *
     * @throws Throwable
     */
    protected function validatePayload(array $keys): void
    {
        $payload = $this->fields();

        foreach ($keys as $key) {
            $name = Str::title(str_replace('_', ' ', Str::snake($key)));

            throw_if(blank($payload[$key] ?? null), new InvalidArgumentException($name . $this->base));
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function fields(): array
    {
        return array_merge(...$this->payload->all());
    }
}

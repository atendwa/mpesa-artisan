<?php

declare(strict_types=1);

namespace Atendwa\MpesaArtisan\Core;

use Atendwa\MpesaArtisan\Concerns\Core\Driver;
use Atendwa\MpesaArtisan\Services\AccessToken;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Collection;
use Throwable;

class DarajaClient
{
    use Driver;

    private string $endpoint;

    /**
     * @var array<string, mixed>|list<array<string, mixed>>
     */
    private array $payload;

    /**
     * @return $this
     */
    public function endpoint(string $endpoint): self
    {
        $this->endpoint = $endpoint;

        return $this;
    }

    /**
     * @param  array<string, mixed>|list<array<string, mixed>>  $payload
     *
     * @return $this
     */
    public function payload(array $payload): self
    {
        $this->payload = $payload;

        return $this;
    }

    /**
     * @return Collection<array-key, mixed>
     *
     * @throws ConnectionException
     * @throws Throwable
     */
    public function initiate(): Collection
    {
        $response = daraja_request()
            ->withToken($this->fetchToken())
            ->acceptJson()
            ->post($this->endpoint, $this->payload);
        $answer = $response->collect();

        if ($response->failed() && ! $answer->has('errorMessage')) {
            $answer = $answer->merge([
                'errorCode' => (string) $response->status(),
                'errorMessage' => "M-Pesa answered with status {$response->status()}.",
            ]);
        }

        return parse_response($answer);
    }

    /**
     * @throws Throwable
     */
    private function fetchToken(): string
    {
        return (new AccessToken)->driver($this->driverKey)
            ->useConsumerKeyPair($this->useConsumerKeyPair)
            ->generate();
    }
}

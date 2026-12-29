<?php

declare(strict_types=1);

namespace Atendwa\MpesaArtisan\Core;

use Atendwa\MpesaArtisan\Concerns\Core\Driver;
use Atendwa\MpesaArtisan\Services\AccessToken;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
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
        $response = $this->send();

        if ($this->refusesToken($response)) {
            Cache::forget(access_token_key($this->driverKey, $this->useConsumerKeyPair));
            $response = $this->send();
        }

        $answer = $response->collect();
        $failed = $response->failed() || $this->refusesToken($response);

        if ($failed && ! $answer->has('errorMessage')) {
            $answer = $answer->merge([
                'errorCode' => (string) $response->status(),
                'errorMessage' => "M-Pesa answered with status {$response->status()}.",
            ]);
        }

        return parse_response($answer);
    }

    /**
     * @throws ConnectionException
     * @throws Throwable
     */
    private function send(): Response
    {
        return daraja_request()
            ->withToken($this->fetchToken())
            ->acceptJson()
            ->post($this->endpoint, $this->payload);
    }

    private function refusesToken(Response $response): bool
    {
        return $response->status() !== 200 && str_contains($response->body(), 'Access Token');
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

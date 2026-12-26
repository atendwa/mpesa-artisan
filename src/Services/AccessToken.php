<?php

declare(strict_types=1);

namespace Atendwa\MpesaArtisan\Services;

use Atendwa\MpesaArtisan\Concerns\Core\Driver;
use Atendwa\MpesaArtisan\Support\API\Credentials;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class AccessToken
{
    use Driver;

    /**
     * @throws Throwable
     */
    public function generate(): string
    {
        return match ((bool) config('mpesa.cache.enabled')) {
            true => $this->fetchTokenFromCache(),
            default => $this->fetchToken(),
        };
    }

    /**
     * @throws ConnectionException
     * @throws Throwable
     */
    private function fetchToken(): string
    {
        $credentials = (new Credentials)->driver($this->driverKey)
            ->useConsumerKeyPair($this->useConsumerKeyPair);

        [$key, $secret] = $credentials->generate();

        return force_string(Http::withBasicAuth($key, $secret)
            ->baseUrl(fetch_base_url())
            ->get(force_string(config('mpesa.endpoints.access_token')))
            ->collect()
            ->get('access_token'));
    }

    /**
     * @throws RuntimeException
     */
    private function fetchTokenFromCache(): string
    {
        $key = access_token_key($this->driverKey, $this->useConsumerKeyPair);
        $cached = Cache::get($key);

        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $token = $this->fetchToken();

        if ($token !== '') {
            Cache::put($key, $token, $this->lifetime());
        }

        return $token;
    }

    private function lifetime(): int
    {
        $seconds = config('mpesa.cache.ttl');

        return is_numeric($seconds) ? (int) $seconds : 3300;
    }
}

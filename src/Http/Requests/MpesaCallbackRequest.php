<?php

declare(strict_types=1);

namespace Atendwa\MpesaArtisan\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class MpesaCallbackRequest extends FormRequest
{
    /**
     * @var Collection<array-key, mixed>
     */
    protected Collection $response;

    /**
     * @return Collection<array-key, mixed>
     */
    public function fetchResponse(): Collection
    {
        return $this->response ?? $this->parse();
    }

    public function successful(): bool
    {
        $this->response = $this->fetchResponse();

        $code = $this->response->get('resultCode');

        return $code === 0 || $code === '0';
    }

    public function log(): void
    {
        Log::info($this->fetchResponse());
    }

    /**
     * @return Collection<array-key, mixed>
     */
    private function parse(): Collection
    {
        $body = (array) json_decode($this->getContent(), true);
        $result = data_get($body, 'Body.stkCallback') ?? data_get($body, 'Result') ?? $body;

        $response = flatten_response(collect((array) $result));

        return $response->has('responseCode') && ! $response->has('resultCode')
            ? $response->put('resultCode', $response->get('responseCode'))
            : $response;
    }
}

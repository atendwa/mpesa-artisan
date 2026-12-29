<?php

declare(strict_types=1);

namespace Atendwa\MpesaArtisan\Support;

use Illuminate\Support\Collection;

class ParseResponse
{
    private const array ACCEPTED = ['0', '200', '1000', '4000'];

    /**
     * @var Collection<array-key, mixed>
     */
    private Collection $response;

    /**
     * @param  Collection<covariant array-key, covariant mixed>  $response
     *
     * @return Collection<array-key, mixed>
     */
    public function index(Collection $response): Collection
    {
        $this->response = flatten_response($response);
        $this->findCode();
        $this->checkErrors();

        $this->checkStatus('responseCode', 'successfulResponse');
        $this->checkStatus('resultCode', 'successfulResult');
        $this->assertSuccess();

        $description = $this->response->get('responseDescription') ?? '';
        $customerMessage = $this->response->get('customerMessage') ?? '';

        if ($description === $customerMessage) {
            $this->response->forget('customerMessage');
        }

        return $this->response;
    }

    private function findCode(): void
    {
        $code = $this->response->only(['responseStatus', 'rescode', 'code', 'status'])->first(static fn (mixed $value): bool => is_numeric($value));

        if ($code !== null && ! $this->response->has('responseCode')) {
            $this->response->put('responseCode', $code);
        }
    }

    private function checkErrors(): void
    {
        $hasErrors = $this->response->has('errorMessage');
        $this->response->put('hasErrors', $hasErrors);

        if ($hasErrors) {
            $this->queryDirectory();
        }
    }

    private function queryDirectory(): void
    {
        $code = force_string($this->response->get('errorCode'));
        $this->response->put('errorDefinition', query_directory($code));
    }

    private function checkStatus(string $key, string $statusKey): void
    {
        $code = $this->response->get($key);
        $code = is_int($code) ? (string) $code : force_string($code);

        if (filled($code)) {
            $this->addStatus(reduce_character($code), $key, $statusKey);
        }
    }

    private function assertSuccess(): void
    {
        $noErrors = ! $this->response->get('hasErrors');
        $response = $this->response->get('successfulResponse');
        $result = $this->response->get('successfulResult');

        $this->response->put('absoluteSuccess', $noErrors && $response && $result);
    }

    private function addStatus(
        string $code,
        string $key,
        string $statusKey
    ): void {
        $this->response->put($key, $code);
        $this->response->put($statusKey, $code === '0' || ($key === 'responseCode' && $this->isAccepted($code)));
    }

    private function isAccepted(string $code): bool
    {
        return in_array($code, self::ACCEPTED, true) || str_starts_with($code, 'AG_');
    }
}

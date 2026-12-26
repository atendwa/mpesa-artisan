<?php

declare(strict_types=1);

namespace Atendwa\MpesaArtisan\Support\API;

use Atendwa\MpesaArtisan\Concerns\Core\Driver;
use Exception;
use Illuminate\Support\Facades\File;
use Throwable;

class SecurityCredential
{
    use Driver;

    /**
     * @throws Throwable
     */
    public function generate(): string
    {
        $credential = $this->setting('security_credential');

        throw_if(blank($credential), new Exception('Security Credential is not set!'));

        $certificate = config('mpesa.environment') === 'sandbox' ? 'sandbox.cert' : 'live.cert';
        $isEncrypted = openssl_public_encrypt($credential, $encrypted, File::get(__DIR__ . '/../../Storage/Certificates/' . $certificate));

        throw_if(! $isEncrypted || ! is_string($encrypted), new Exception('The Security Credential could not be encrypted.'));

        return base64_encode($encrypted);
    }
}

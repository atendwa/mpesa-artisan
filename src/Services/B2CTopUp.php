<?php

declare(strict_types=1);

namespace Atendwa\MpesaArtisan\Services;

use Atendwa\MpesaArtisan\Concerns\Utilities\CommonBusinessAPI;

class B2CTopUp
{
    use CommonBusinessAPI;

    protected function commandId(): string
    {
        return 'BusinessPayToBulk';
    }

    protected function endpoint(): string
    {
        return force_string(config('mpesa.endpoints.b2c_top_up'));
    }
}

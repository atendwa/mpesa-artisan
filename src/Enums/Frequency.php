<?php

declare(strict_types=1);

namespace Atendwa\MpesaArtisan\Enums;

enum Frequency: string
{
    case Once = '1';
    case Daily = '2';
    case Weekly = '3';
    case Monthly = '4';
    case EveryTwoMonths = '5';
    case Quarterly = '6';
    case EverySixMonths = '7';
    case Yearly = '8';
}

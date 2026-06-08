<?php

namespace App\Domain\Pricing;

enum Currency: string
{
    case LKR = 'LKR';
    case USD = 'USD';
    case GBP = 'GBP';
    case EUR = 'EUR';
    case AUD = 'AUD';

    public function symbol(): string
    {
        return match ($this) {
            self::LKR => 'Rs',
            self::USD => '$',
            self::GBP => '£',
            self::EUR => '€',
            self::AUD => 'A$',
        };
    }

    public function decimalPlaces(): int
    {
        return 2;
    }
}

<?php

namespace App\Support;

class Money
{
    public static function format(int $cents, string $currency = 'LKR'): string
    {
        $symbol = match (strtoupper($currency)) {
            'LKR' => 'Rs',
            'USD' => '$',
            'GBP' => '£',
            'EUR' => '€',
            'AUD' => 'A$',
            default => strtoupper($currency).' ',
        };

        return $symbol.' '.number_format($cents / 100, 2);
    }
}

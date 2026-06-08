<?php

namespace App\Domain\Pricing;

final class Money
{
    public function __construct(
        public readonly int $cents,
        public readonly Currency $currency = Currency::LKR,
    ) {}

    public static function of(int $cents, Currency|string $currency = Currency::LKR): self
    {
        return new self($cents, is_string($currency) ? Currency::from($currency) : $currency);
    }

    public function plus(Money $other): self
    {
        $this->assertSameCurrency($other);

        return new self($this->cents + $other->cents, $this->currency);
    }

    public function minus(Money $other): self
    {
        $this->assertSameCurrency($other);

        return new self($this->cents - $other->cents, $this->currency);
    }

    public function multiply(int $factor): self
    {
        return new self($this->cents * $factor, $this->currency);
    }

    public function format(): string
    {
        return $this->currency->symbol().' '.number_format($this->cents / 100, $this->currency->decimalPlaces());
    }

    private function assertSameCurrency(Money $other): void
    {
        if ($this->currency !== $other->currency) {
            throw new \DomainException('Currency mismatch.');
        }
    }
}

<?php

namespace App\Shared\Domain\ValueObject;

use Doctrine\ORM\Mapping as ORM;
use InvalidArgumentException;

#[ORM\Embeddable]
final class Money
{
    #[ORM\Column(name: 'amount_in_cents')]
    private int $amountInCents;

    #[ORM\Column(length: 3)]
    private string $currency;

    public function __construct(int $amountInCents, string $currency = 'EUR')
    {
        if ($amountInCents < 0) {
            throw new InvalidArgumentException('Money amount cannot be negative.');
        }

        $currency = strtoupper($currency);
        if (3 !== strlen($currency)) {
            throw new InvalidArgumentException('Currency must use ISO-4217 format.');
        }

        $this->amountInCents = $amountInCents;
        $this->currency = $currency;
    }

    public function getAmountInCents(): int
    {
        return $this->amountInCents;
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }

    public function format(): string
    {
        return number_format($this->amountInCents / 100, 2, ',', '.') . ' ' . $this->currency;
    }
}

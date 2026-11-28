<?php

declare(strict_types=1);

namespace App\Domain\Partners;

/**
 * An amount of US dollars, counted in whole cents so that no sum or share is
 * ever a float.
 */
final readonly class Usd
{
    private function __construct(public int $cents) {}

    public static function ofCents(int $cents): self
    {
        return new self($cents);
    }

    /**
     * An amount counted in `$unitsPerCent`ths of a cent, rounded to the cent,
     * half away from zero (so a refund rounds like the sale it reverses).
     */
    public static function rounded(int $amount, int $unitsPerCent): self
    {
        $cents = intdiv($amount, $unitsPerCent);
        if (abs($amount % $unitsPerCent) * 2 >= $unitsPerCent) {
            $cents += $amount < 0 ? -1 : 1;
        }

        return new self($cents);
    }

    public function plus(self $other): self
    {
        return new self($this->cents + $other->cents);
    }

    /** For CSV: "1234.56", "-8.99". */
    public function decimal(): string
    {
        return ($this->cents < 0 ? '-' : '').intdiv(abs($this->cents), 100).'.'.str_pad((string) (abs($this->cents) % 100), 2, '0', STR_PAD_LEFT);
    }

    /** For the page: "$1,234.56", "-$8.99". */
    public function display(): string
    {
        return ($this->cents < 0 ? '-' : '').'$'.number_format(intdiv(abs($this->cents), 100)).'.'.str_pad((string) (abs($this->cents) % 100), 2, '0', STR_PAD_LEFT);
    }
}

<?php

namespace App\Services\Pricing;

class PerKgCalculator implements PriceCalculator
{
    public function calculate(int $unitPrice, float $quantity): int
    {
        return (int) round($unitPrice * $quantity);
    }
}

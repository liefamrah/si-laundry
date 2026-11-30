<?php

namespace App\Services\Pricing;

class FlatCalculator implements PriceCalculator
{
    public function calculate(int $unitPrice, float $quantity): int
    {
        return $unitPrice;
    }
}

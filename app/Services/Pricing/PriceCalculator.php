<?php

namespace App\Services\Pricing;

interface PriceCalculator
{
    public function calculate(int $unitPrice, float $quantity): int;
}

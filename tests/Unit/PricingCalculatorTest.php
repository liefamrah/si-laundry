<?php

namespace Tests\Unit;

use App\Services\Pricing\FlatCalculator;
use App\Services\Pricing\PerItemCalculator;
use App\Services\Pricing\PerKgCalculator;
use App\Services\Pricing\PriceCalculator;
use PHPUnit\Framework\TestCase;

class PricingCalculatorTest extends TestCase
{
    public function test_per_kg_calculator_multiplies_and_rounds(): void
    {
        $calculator = new PerKgCalculator;

        $this->assertInstanceOf(PriceCalculator::class, $calculator);
        $this->assertSame(31500, $calculator->calculate(7000, 4.5));
        $this->assertSame(17500, $calculator->calculate(7000, 2.5));
    }

    public function test_per_item_calculator_multiplies_unit_price_by_quantity(): void
    {
        $calculator = new PerItemCalculator;

        $this->assertInstanceOf(PriceCalculator::class, $calculator);
        $this->assertSame(45000, $calculator->calculate(15000, 3));
    }

    public function test_flat_calculator_returns_unit_price_regardless_of_quantity(): void
    {
        $calculator = new FlatCalculator;

        $this->assertInstanceOf(PriceCalculator::class, $calculator);
        $this->assertSame(25000, $calculator->calculate(25000, 1));
        $this->assertSame(25000, $calculator->calculate(25000, 5));
    }
}

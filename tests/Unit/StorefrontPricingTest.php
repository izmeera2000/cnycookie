<?php

namespace Tests\Unit;

use App\Services\StorefrontPricing;
use PHPUnit\Framework\TestCase;

class StorefrontPricingTest extends TestCase
{
    public function test_fixed_commission_is_calculated_per_unit(): void
    {
        $pricing = new StorefrontPricing;

        $items = $pricing->addCommissions([
            [
                'name' => 'Cookie',
                'price' => 28,
                'quantity' => 2,
                'commission_rate' => 1,
                'commission_type' => 'fixed',
            ],
        ], 0);

        $this->assertSame(2.0, $items[0]['commission_amount']);
    }
}

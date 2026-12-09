<?php

namespace Tests\Unit;

use App\Services\ProcurementValueClassifier as RouteValue;
use PHPUnit\Framework\TestCase;

class ProcurementValueClassifierTest extends TestCase
{
    public function test_routing_uses_larger_of_estimate_and_preferred_quotation(): void
    {
        $this->assertSame('higher', RouteValue::category('19000.00', '21000.00'));
        $this->assertSame(2_100_000, RouteValue::routingCents('19000.00', '21000.00'));
        $this->assertSame('higher', RouteValue::category('25000.00', '19000.00'));
        $this->assertSame('lower', RouteValue::category('19000.00', '19500.00'));
    }

    public function test_boundary_values(): void
    {
        $this->assertSame('lower', RouteValue::category('20000.00', '20000.00'));
        $this->assertSame('higher', RouteValue::category('20000.00', '20000.01'));
        $this->assertSame('higher', RouteValue::category('50000.00', '49999.99'));
        $this->assertSame('outside_scope', RouteValue::category('50000.01', '19000.00'));
        $this->assertSame('outside_scope', RouteValue::category('0.00', '0.00'));
        $this->assertFalse(RouteValue::isLowerValue('19000.00', '0.00'));
        $this->assertFalse(RouteValue::isLowerValue('19000.00', '20000.01'));
    }

    public function test_draft_estimate_is_only_provisional(): void
    {
        $this->assertSame('lower', RouteValue::category('19000.00'));
        $this->assertSame('higher', RouteValue::category('19000.00', '21000.00'));
    }
}

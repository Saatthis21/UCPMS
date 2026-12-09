<?php

namespace Tests\Unit;

use App\Services\HigherValueLocalOrder;
use PHPUnit\Framework\TestCase;

class HigherValueLocalOrderPathTest extends TestCase
{
    public function test_only_private_higher_value_pdf_paths_are_recognized(): void
    {
        $this->assertTrue(HigherValueLocalOrder::isPrivatePdfPath(
            'local_orders/higher_value/LO-2026-000024-unique.draft.pdf'
        ));
        $this->assertTrue(HigherValueLocalOrder::isPrivatePdfPath(
            'local_orders/higher_value/LO-2026-000024-unique.approved.pdf'
        ));
        $this->assertFalse(HigherValueLocalOrder::isPrivatePdfPath(
            'local_orders/LO-2026-000027.pdf'
        ));
        $this->assertFalse(HigherValueLocalOrder::isPrivatePdfPath(
            'local_orders/higher_value/../other.pdf'
        ));
        $this->assertFalse(HigherValueLocalOrder::isPrivatePdfPath(null));
        $this->assertFalse(HigherValueLocalOrder::isPrivatePdfPath(
            'local_orders/higher_value/secret.items.json'
        ));
    }
}

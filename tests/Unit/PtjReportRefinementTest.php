<?php

namespace Tests\Unit;

use App\Http\Controllers\ReportController;
use App\Models\DeliveryOrder;
use App\Models\LocalOrder;
use App\Models\ProcurementRequest;
use Illuminate\Support\Collection;
use ReflectionMethod;
use Tests\TestCase;

/**
 * In-memory regression checks for the PTJ report classification and presentation.
 * No database migrations or test records are required by these tests.
 */
class PtjReportRefinementTest extends TestCase
{
    private function reportMethod(string $method, mixed ...$arguments): mixed
    {
        return (new ReflectionMethod(ReportController::class, $method))
            ->invoke(new ReportController(), ...$arguments);
    }

    private function record(string $status, string $estimate = '1000.00', ?string $approved = '900.00'): ProcurementRequest
    {
        $record = new ProcurementRequest([
            'request_status' => $status,
            'estimated_amount' => $estimate,
            'approved_amount' => $approved,
            'request_title' => 'Illustrative procurement',
        ]);
        $record->procurement_request_id = 42;
        $record->setRelation('selectedQuotation', null);
        $record->setRelation('localOrder', null);

        return $record;
    }

    public function test_final_approval_distinguishes_lower_and_higher_value_requests(): void
    {
        $lower = $this->record('Approved_KJ', '20000.00', '19999.99');
        $higherEstimate = $this->record('Approved_KJ', '20000.01', '19999.99');
        $higherQuotation = $this->record('Approved_KJ', '19000.00', '21000.00');
        $committeeVerified = $this->record('Approved_JKSH', '25000.00', '24000.00');
        $pendingCommittee = $this->record('Pending_JKSH_Verification', '25000.00', '24000.00');

        $this->assertTrue($this->reportMethod('ptjReportIsFinallyApproved', $lower));
        $this->assertFalse($this->reportMethod('ptjReportIsFinallyApproved', $higherEstimate));
        $this->assertFalse($this->reportMethod('ptjReportIsFinallyApproved', $higherQuotation));
        $this->assertTrue($this->reportMethod('ptjReportIsFinallyApproved', $committeeVerified));
        $this->assertFalse($this->reportMethod('ptjReportIsFinallyApproved', $pendingCommittee));
    }

    public function test_every_workflow_status_has_a_summary_category(): void
    {
        $expected = [
            'Draft' => 'draft',
            'Pending_Verifier' => 'under_review',
            'Pending_Verifier_Edit' => 'amendment',
            'Pending_KJ' => 'under_review',
            'Pending_Edit' => 'amendment',
            'Approved_KJ' => 'execution',
            'Pending_JKSH_Verification' => 'under_review',
            'Pending_JKSH_Correction' => 'under_review',
            'Approved_JKSH' => 'execution',
            'Rejected_JKSH' => 'rejected',
            'Deferred_JKSH' => 'deferred',
            'Rejected_KJ' => 'rejected',
            'Approved_Bendahari' => 'execution',
            'Rejected_Bendahari' => 'rejected',
            'LO_Generated' => 'execution',
            'Delivery_Received' => 'execution',
            'Completed' => 'completed',
            'Unknown_Future_Status' => 'other',
        ];

        foreach ($expected as $status => $category) {
            $this->assertSame($category, $this->reportMethod('ptjReportLifecycleGroup', $this->record($status)), $status);
        }

        $this->assertSame('under_review', $this->reportMethod(
            'ptjReportLifecycleGroup', $this->record('Approved_KJ', '30000.00', '29000.00')
        ));
    }

    public function test_draft_local_order_is_not_exposed_as_an_authorised_order(): void
    {
        $record = $this->record('Approved_KJ');
        $lo = new LocalOrder(['lo_status' => 'Draft', 'lo_number' => 'LO-DRAFT-EXAMPLE']);
        $lo->setRelation('selectedQuotation', null);
        $lo->setRelation('deliveryOrder', null);
        $record->setRelation('localOrder', $lo);

        $row = $this->reportMethod('ptjReportRow', $record, []);
        $this->assertNull($row['local_order']);
        $this->assertSame('Awaiting LO Authorisation', $row['order_status']);
        $this->assertNull($row['payment_status']);
    }

    public function test_completed_procurement_keeps_invoice_and_payment_status_independent(): void
    {
        $record = $this->record('Completed');
        $lo = new LocalOrder(['lo_status' => 'Delivered', 'lo_number' => 'LO-TEST-001']);
        $delivery = new DeliveryOrder([
            'invoice_verification_status' => 'Returned',
            'invoice_reference' => 'INV-TEST-001',
            'ir_number' => 'IR-TEST-001',
            'payment_status' => 'Pending',
            'delivery_date' => '2026-12-10',
        ]);

        $lo->setRelation('selectedQuotation', null);
        $lo->setRelation('deliveryOrder', $delivery);
        $record->setRelation('localOrder', $lo);

        $row = $this->reportMethod('ptjReportRow', $record, ['Completed' => 'Procurement Completed']);
        $this->assertSame('Procurement Completed', $row['status']);
        $this->assertSame('Returned', $row['invoice_status']);
        $this->assertSame('Pending', $row['payment_status']);
        $this->assertSame('IR-TEST-001', $row['ir_number']);
        $this->assertNull($row['paid_date']);

        $delivery->payment_status = 'Paid';
        $delivery->invoice_verification_status = 'Verified';
        $delivery->paid_at = '2026-12-12 10:30:00';
        $row = $this->reportMethod('ptjReportRow', $record, ['Completed' => 'Procurement Completed']);
        $this->assertSame('Paid', $row['payment_status']);
        $this->assertSame('Verified', $row['invoice_status']);
        $this->assertSame('12 Dec 2026', $row['paid_date']);

        $pdf = $this->reportMethod('ptjCompactPdfRegister', new Collection([$row]));
        $this->assertStringContainsString('IR-TEST-001', $pdf['rows'][0]['invoice']);
        $this->assertStringContainsString('INV-TEST-001', $pdf['rows'][0]['invoice']);
        $this->assertStringContainsString('12 Dec 2026', $pdf['rows'][0]['payment']);
    }
}

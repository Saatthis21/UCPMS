<?php

namespace Tests\Unit;

use App\Http\Controllers\ReportController;
use App\Models\DeliveryOrder;
use App\Models\LocalOrder;
use App\Models\ProcurementRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use ReflectionMethod;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Tests\TestCase;

/**
 * Supplementary reporting checks. They use in-memory records, not the live database.
 */
class ReportRefinementTest extends TestCase
{
    private function reportMethod(string $method, mixed ...$arguments): mixed
    {
        return (new ReflectionMethod(ReportController::class, $method))
            ->invoke(new ReportController(), ...$arguments);
    }

    private function procurement(int $id, int $ptj, string $status, string $estimate, ?string $approved): ProcurementRequest
    {
        $record = new ProcurementRequest([
            'ptj_id' => $ptj,
            'request_status' => $status,
            'estimated_amount' => $estimate,
            'approved_amount' => $approved,
            'request_title' => 'Example procurement',
        ]);
        $record->procurement_request_id = $id;
        $record->setRelation('user', null);
        $record->setRelation('ptjDepartment', null);
        $record->setRelation('selectedQuotation', null);
        $record->setRelation('localOrder', null);
        return $record;
    }

    public function test_department_and_university_summaries_use_the_same_approval_rules(): void
    {
        $records = [
            $this->procurement(1, 1, 'Approved_KJ', '20000', '19000'),
            $this->procurement(2, 1, 'Approved_KJ', '20000.01', '19000'),
            $this->procurement(3, 2, 'Approved_JKSH', '25000', '24000'),
            $this->procurement(4, 2, 'Draft', '500', null),
            $this->procurement(5, 2, 'Pending_Verifier_Edit', '600', null),
            $this->procurement(6, 2, 'Deferred_JKSH', '22000', null),
            $this->procurement(7, 2, 'Completed', '1000', '900'),
        ];
        // A minimal in-memory iterator exercising the shared aggregation logic.
        $query = new class($records) {
            public function __construct(private array $records) {}
            public function select(array $fields): self { return $this; }
            public function lazyById(int $size, string $id) { return collect($this->records); }
        };
        $summary = $this->reportMethod('procurementReportSummary', $query);
        $this->assertEquals(43900, $summary['approved_value']);
        $this->assertSame(3, $summary['approved_count']);
        $this->assertSame(7, $summary['total']);
        $this->assertSame(7, array_sum($summary['groups']));
        $this->assertSame(1, $summary['groups']['draft']);
        $this->assertSame(1, $summary['groups']['amendment']);
        $this->assertSame(1, $summary['groups']['deferred']);
        $this->assertSame(1, $summary['groups']['under_review']);
        $this->assertEquals(19000, $summary['departments']->get(1)->final_approved_value);
        $this->assertEquals(24900, $summary['departments']->get(2)->final_approved_value);
    }

    public function test_order_register_keeps_invoice_voucher_and_payment_status_distinct(): void
    {
        $request = $this->procurement(1, 1, 'Completed', '1000', '900');
        $order = new LocalOrder(['lo_number' => 'LO-TEST', 'lo_status' => 'Generated', 'lo_date' => '2026-12-15', 'total_amount' => 900]);
        $delivery = new DeliveryOrder([
            'payment_status' => 'Pending',
            'delivery_date' => '2026-12-16',
            'invoice_verification_status' => 'Verified',
            'invoice_verified_by' => 5,
            'invoice_verified_at' => '2026-12-16 09:00:00',
            'invoice_reference' => 'INV-TEST',
            'ir_number' => 'IR-TEST',
            'voucher_file_path' => 'test.pdf',
            'voucher_details' => [
                'generation_mode' => 'finance_direct',
                'confirmed_at' => '2026-12-16 10:00:00',
                'prepared_by_user_id' => 6,
                'ir_number' => 'IR-TEST',
                'invoice_reference' => 'INV-TEST',
            ],
        ]);
        $order->setRelation('procurementRequest', $request);
        $order->setRelation('selectedQuotation', null);
        $order->setRelation('deliveryOrder', $delivery);

        $row = $this->reportMethod('financialOrderRow', $order);
        $this->assertSame('IR-TEST', $row['ir_number']);
        $this->assertSame('Verified', $row['invoice_status']);
        $this->assertSame('Awaiting Approval', $row['voucher_status']);
        $this->assertSame('Pending', $row['payment_status']);
        $this->assertNull($row['paid_date']);

        $delivery->voucher_approved_by = 7;
        $delivery->voucher_approved_at = '2026-12-16 11:00:00';
        $delivery->voucher_details = array_merge($delivery->voucher_details, [
            'approved_by_user_id' => 7,
            'approved_at' => $delivery->voucher_approved_at->toDateTimeString(),
        ]);
        $delivery->payment_status = 'Paid';
        $delivery->paid_at = '2026-12-17 12:00:00';
        $row = $this->reportMethod('financialOrderRow', $order);
        $this->assertSame('Approved', $row['voucher_status']);
        $this->assertSame('Paid', $row['payment_status']);
        $this->assertSame('17 Dec 2026', $row['paid_date']);
    }

    public function test_new_workflow_events_and_unknown_events_have_audit_categories(): void
    {
        foreach ([
            'User Account Created' => 'user_management',
            'PTJ Submitted Procurement Request to Verifier' => 'procurement',
            'Verifier Forwarded Procurement Request to KJ' => 'approval',
            'KJ Approved Procurement Request' => 'approval',
            'JKSH B Decision Recorded' => 'approval',
            'Finance Officer Generated Draft LO' => 'execution',
            'Bendahari Approved Higher-Value Local Order' => 'execution',
            'KJ Verified Invoice' => 'execution',
            'PTJ Resubmitted Invoice' => 'execution',
            'Payment Voucher Submitted' => 'payment',
            'Payment Voucher Approved' => 'payment',
            'Bendahari Marked Payment as Paid' => 'payment',
            'Unrecognised event' => 'other',
        ] as $action => $category) {
            $this->assertSame($category, $this->reportMethod('auditActionCategory', $action), $action);
        }
        $labels = $this->reportMethod('roleLabels');
        $this->assertSame('PTJ Verifier', $labels['verifier']);
        $this->assertSame('Finance Officer', $labels['finance_officer']);
    }

    public function test_unauthorised_report_type_and_export_are_rejected_before_data_retrieval(): void
    {
        foreach ([
            ['ptj', 'system_audit', 'pdf'],
            ['kj', 'university_procurement_financial', 'excel'],
            ['admin', 'procurement_approval_audit', 'pdf'],
            ['bendahari', 'system_audit', 'excel'],
            ['verifier', 'department_procurement_order', ''],
        ] as [$role, $report, $export]) {
            $user = new User();
            $user->role = $role;
            Auth::shouldReceive('user')->once()->andReturn($user);
            try {
                (new ReportController())->index(Request::create('/report', 'GET', [
                    'report_type' => $report,
                    'export' => $export,
                ]));
                $this->fail('Unauthorised report was not blocked: ' . $role);
            } catch (HttpExceptionInterface $exception) {
                $this->assertSame(403, $exception->getStatusCode());
            }
        }
    }
}

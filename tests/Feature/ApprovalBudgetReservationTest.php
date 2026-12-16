<?php

namespace Tests\Feature;

use App\Http\Controllers\ProcurementController;
use App\Models\Approval;
use App\Models\ProcurementRequest;
use App\Models\PtjBudget;
use App\Models\PtjDepartment;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Budget reservation workflow checks supporting existing UCPMS-TC-05-019.
 *
 * Uses existing routes and controllers, rolls back test data and fakes the
 * queue and file storage. No live Gemini evaluation is performed.
 */
class ApprovalBudgetReservationTest extends TestCase
{
    private bool $transactionStarted = false;

    protected function setUp(): void
    {
        parent::setUp();

        if (!app()->environment('testing')
            || config('database.default') !== 'mysql'
            || config('database.connections.mysql.database') !== 'ucpms_testing') {
            $this->markTestSkipped('Use the isolated ucpms_testing MySQL database.');
        }

        $database = DB::selectOne('SELECT DATABASE() AS database_name');

        if ($database->database_name !== 'ucpms_testing') {
            $this->markTestSkipped('Actual database is not ucpms_testing.');
        }

        DB::beginTransaction();
        $this->transactionStarted = true;

        Queue::fake();
        Storage::fake('public');
        Storage::fake('local');
    }

    protected function tearDown(): void
    {
        if ($this->transactionStarted) {
            DB::rollBack();
        }

        parent::tearDown();
    }

    private function scenario(int $allocation = 100000): array
    {
        $suffix = bin2hex(random_bytes(4));

        $department = PtjDepartment::create([
            'department_name' => 'Validation Test ' . $suffix,
            'department_code' => 'V' . $suffix,
            'is_active' => true,
        ]);

        $staff = User::create([
            'staff_id' => 'V' . $suffix,
            'user_name' => 'Validation test staff',
            'email' => 'v' . $suffix . '@example.test',
            'role' => 'ptj',
            'ptj_id' => $department->getKey(),
            'password' => 'password123',
            'is_active' => true,
        ]);

        $budget = PtjBudget::create([
            'ptj_id' => $department->getKey(),
            'budget_year' => now()->year,
            'allocated_amount' => $allocation,
            'used_amount' => 0,
            'reserved_amount' => 0,
        ]);

        $vendors = [];

        for ($index = 0; $index < 3; $index++) {
            $vendors[] = Vendor::create([
                'company_name' => 'Validation Supplier ' . $suffix . '-' . $index,
                'ssm_number' => 'SSM' . $suffix . $index,
                'mof_number' => 'MOF' . $suffix . $index,
                'bank_account' => 'TEST' . $suffix . $index,
                'vendor_rating' => 0,
            ]);
        }

        $verifier = User::create([
            'staff_id' => 'VR' . $suffix,
            'user_name' => 'Budget test verifier',
            'email' => 'vr' . $suffix . '@example.test',
            'role' => 'verifier',
            'ptj_id' => $department->getKey(),
            'password' => 'password123',
            'is_active' => true,
        ]);

        $kj = User::create([
            'staff_id' => 'KJ' . $suffix,
            'user_name' => 'Budget test KJ',
            'email' => 'kj' . $suffix . '@example.test',
            'role' => 'kj',
            'ptj_id' => $department->getKey(),
            'password' => 'password123',
            'is_active' => true,
        ]);

        return compact('staff', 'budget', 'vendors', 'suffix', 'verifier', 'kj');
    }

    private function payload(array $data): array
    {
        $quotations = [];
        $amounts = [1300, 1600, 1800];

        foreach ($data['vendors'] as $index => $vendor) {
            $quotations[] = [
                'vendor_id' => $vendor->getKey(),
                'quotation_reference_number' => 'VAL-' . $data['suffix'] . '-' . $index,
                'quotation_date' => today()->toDateString(),
                'total_amount' => $amounts[$index],
                'warranty_period' => 12,
                'delivery_lead_time' => 7,
                'payment_terms' => '30 days',
                'quotation_file' => UploadedFile::fake()->create(
                    'quotation-' . $index . '.pdf', 20, 'application/pdf'
                ),
            ];
        }

        return [
            'request_title' => 'Validation Request ' . $data['suffix'],
            'request_description' => 'Test fixture only',
            'items' => [[
                'item_name' => 'Equipment',
                'item_description' => 'Equipment for validation testing',
                'quantity' => 3,
                'unit_price' => 500,
            ]],
            'quotations' => $quotations,
        ];
    }

    private function storeUrl(): string
    {
        return action([ProcurementController::class, 'store']);
    }

    private function submitUrl(ProcurementRequest $request): string
    {
        return action([ProcurementController::class, 'submitToVerifier'], [$request->getKey()]);
    }

    private function createDraft(array $data, ?array $payload = null): ProcurementRequest
    {
        $payload = $payload ?? $this->payload($data);

        $this->actingAs($data['staff'])->post($this->storeUrl(), $payload)
            ->assertRedirect(route('ptj.procurement.index'))
            ->assertSessionHas('success');

        $request = ProcurementRequest::where('user_id', $data['staff']->getKey())
            ->where('request_title', $payload['request_title'])
            ->firstOrFail();

        $this->assertSame('Draft', $request->request_status);
        $this->assertEquals(0, (float) $data['budget']->fresh()->reserved_amount);

        return $request;
    }

    private function submitPayload(ProcurementRequest $request, int $index): array
    {
        $quote = $request->quotations()->orderBy('quotation_id')->get()[$index];

        return [
            'proposed_quotation_id' => $quote->getKey(),
            'selection_justification' => 'Reviewed the supplied quotations for testing.',
        ];
    }

    /**
     * Submit through the real PTJ route, not by manually creating an
     * artificial request status or reservation.
     * Estimated RM1,500; selected RM1,600; reserved RM1,600.
     */
    private function submitRequest(array $data): ProcurementRequest
    {
        $request = $this->createDraft($data);

        $this->actingAs($data['staff'])
            ->post($this->submitUrl($request), $this->submitPayload($request, 1))
            ->assertRedirect(route('ptj.procurement.index'))
            ->assertSessionHas('success');

        $request->refresh();
        $this->assertSame('Pending_Verifier', $request->request_status);
        $this->assertBudget($data, $request, 1600);

        return $request;
    }

    /**
     * Verify that both the request-level hold and the department-level
     * reservation agree, and no amount has been moved into used budget.
     */
    private function assertBudget(array $data, ProcurementRequest $request, int $reserved): void
    {
        $budget = $data['budget']->fresh();

        $this->assertEquals($reserved, (float) $budget->reserved_amount);
        $this->assertEquals($reserved, (float) $request->fresh()->budget_reservation_amount);
        $this->assertEquals(0, (float) $budget->used_amount);
        $this->assertEquals(100000 - $reserved,
            (float) $budget->allocated_amount
            - (float) $budget->used_amount
            - (float) $budget->reserved_amount);
    }

    private function forwardToKj(array $data, ProcurementRequest $request): void
    {
        $this->actingAs($data['verifier'])
            ->post(route('verifier.approvals.forward', $request))
            ->assertRedirect(route('verifier.approvals.index'))
            ->assertSessionHas('success');

        $this->assertSame('Pending_KJ', $request->fresh()->request_status);
        $this->assertBudget($data, $request, 1600);
    }

    public function test_verifier_return_releases_reservation_exactly_once(): void
    {
        $data = $this->scenario();
        $request = $this->submitRequest($data);
        $url = route('verifier.approvals.return', $request);
        $remarks = ['remarks' => 'Please correct the supporting quotation information.'];

        $this->actingAs($data['verifier'])
            ->post($url, $remarks)
            ->assertRedirect(route('verifier.approvals.index'))
            ->assertSessionHas('success');

        $this->assertSame('Pending_Verifier_Edit', $request->fresh()->request_status);
        $this->assertBudget($data, $request, 0);

        // A repeated return must not release budget a second time.
        $this->post($url, $remarks)->assertSessionHasErrors('request_status');
        $this->assertSame('Pending_Verifier_Edit', $request->fresh()->request_status);
        $this->assertBudget($data, $request, 0);
    }

    public function test_kj_return_retains_reservation_for_amendment(): void
    {
        $data = $this->scenario();
        $request = $this->submitRequest($data);
        $this->forwardToKj($data, $request);
        $url = route('kj.approvals.return-edit', $request);
        $remarks = ['remarks' => 'Please amend the procurement specification.'];

        $this->actingAs($data['kj'])
            ->post($url, $remarks)
            ->assertRedirect(route('kj.approvals.index'))
            ->assertSessionHas('success');

        $this->assertSame('Pending_Edit', $request->fresh()->request_status);

        // Intentional policy: a KJ-returned request is still active.
        $this->assertBudget($data, $request, 1600);

        $this->assertTrue(Approval::where('procurement_request_id', $request->getKey())
            ->where('approval_stage', 'KJ')
            ->where('decision', 'Returned')
            ->exists());

        $this->post($url, $remarks)->assertForbidden();
        $this->assertSame('Pending_Edit', $request->fresh()->request_status);
        $this->assertBudget($data, $request, 1600);
    }

    public function test_kj_rejection_releases_reservation_exactly_once(): void
    {
        $data = $this->scenario();
        $request = $this->submitRequest($data);
        $this->forwardToKj($data, $request);
        $url = route('kj.approvals.reject', $request);
        $remarks = ['remarks' => 'The procurement request is no longer required.'];

        $this->actingAs($data['kj'])
            ->post($url, $remarks)
            ->assertRedirect(route('kj.approvals.index'))
            ->assertSessionHas('success');

        $this->assertSame('Rejected_KJ', $request->fresh()->request_status);
        $this->assertBudget($data, $request, 0);

        $this->assertTrue(Approval::where('procurement_request_id', $request->getKey())
            ->where('approval_stage', 'KJ')
            ->where('decision', 'Rejected')
            ->exists());

        // A repeated rejection must not release budget a second time.
        $this->post($url, $remarks)->assertForbidden();
        $this->assertSame('Rejected_KJ', $request->fresh()->request_status);
        $this->assertBudget($data, $request, 0);
    }
}

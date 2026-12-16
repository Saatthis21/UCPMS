<?php

namespace Tests\Feature;

use App\Http\Controllers\ProcurementController;
use App\Jobs\EvaluateQuotationJob;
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
 * Backend validation checks supporting existing UCPMS Module 03 STR cases.
 *
 * Uses existing routes and controllers, rolls back test data and fakes the
 * queue and file storage. No live Gemini evaluation is performed.
 */
class ProcurementRequestValidationTest extends TestCase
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

        return compact('staff', 'budget', 'vendors', 'suffix');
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

    private function assertNoDraftWasSaved(array $data): void
    {
        $this->assertEquals(0, ProcurementRequest::where('user_id', $data['staff']->getKey())->count());
        $this->assertEquals(0, (float) $data['budget']->fresh()->reserved_amount);
        Queue::assertNothingPushed();
    }

    public function test_insufficient_budget_is_rejected_at_submission_without_reservation(): void
    {
        $data = $this->scenario(1000);
        $request = $this->createDraft($data);

        // Drafts may be saved even with insufficient funds.
        // The actual budget check occurs when submitting to the Verifier.
        $this->post($this->submitUrl($request), $this->submitPayload($request, 1))
            ->assertSessionHasErrors('budget');

        $request->refresh();
        $this->assertSame('Draft', $request->request_status);
        $this->assertNull($request->proposed_quotation_id);
        $this->assertEquals(0, (float) $request->budget_reservation_amount);
        $this->assertEquals(0, (float) $data['budget']->fresh()->reserved_amount);
        $this->assertEquals(0, (float) $data['budget']->fresh()->used_amount);
    }

    public function test_estimate_above_direct_purchase_limit_is_rejected(): void
    {
        $data = $this->scenario();
        $payload = $this->payload($data);
        $payload['items'][0]['unit_price'] = 17000; // 3 x RM17,000 = RM51,000.

        $this->actingAs($data['staff'])->post($this->storeUrl(), $payload)
            ->assertSessionHasErrors('estimated_amount');

        $this->assertNoDraftWasSaved($data);
    }

    public function test_proposed_quotation_above_direct_purchase_limit_is_rejected(): void
    {
        $data = $this->scenario();
        $payload = $this->payload($data);
        $payload['quotations'][2]['total_amount'] = 50001;

        // Saving the quotation as an option in a draft is permitted;
        // choosing this quotation for Direct Purchase submission is not.
        $request = $this->createDraft($data, $payload);

        $this->post($this->submitUrl($request), $this->submitPayload($request, 2))
            ->assertSessionHasErrors('proposed_quotation_id');

        $this->assertSame('Draft', $request->fresh()->request_status);
        $this->assertEquals(0, (float) $data['budget']->fresh()->reserved_amount);
    }

    public function test_missing_or_duplicate_vendor_quotations_are_rejected(): void
    {
        $data = $this->scenario();
        $this->actingAs($data['staff']);

        $payload = $this->payload($data);
        array_pop($payload['quotations']);

        $this->post($this->storeUrl(), $payload)
            ->assertSessionHasErrors('quotations');

        $payload = $this->payload($data);
        $payload['quotations'][1]['vendor_id'] = $payload['quotations'][0]['vendor_id'];

        $this->post($this->storeUrl(), $payload)
            ->assertSessionHasErrors('quotations.1.vendor_id');

        $payload = $this->payload($data);
        unset($payload['quotations'][2]['quotation_file']);

        $this->post($this->storeUrl(), $payload)
            ->assertSessionHasErrors('quotations.2.quotation_file');

        $this->assertNoDraftWasSaved($data);
    }

    public function test_unsupported_and_oversized_quotation_files_are_rejected(): void
    {
        $data = $this->scenario();
        $this->actingAs($data['staff']);

        $payload = $this->payload($data);
        $payload['quotations'][0]['quotation_file'] =
            UploadedFile::fake()->create('quotation.txt', 20, 'text/plain');

        $this->post($this->storeUrl(), $payload)
            ->assertSessionHasErrors('quotations.0.quotation_file');

        $payload = $this->payload($data);
        $payload['quotations'][0]['quotation_file'] =
            UploadedFile::fake()->create('oversized.pdf', 5121, 'application/pdf');

        $this->post($this->storeUrl(), $payload)
            ->assertSessionHasErrors('quotations.0.quotation_file');

        $this->assertNoDraftWasSaved($data);
    }

    public function test_valid_request_calculates_estimate_and_reserves_budget_once(): void
    {
        $data = $this->scenario();
        $request = $this->createDraft($data);

        $this->assertEquals(1500, (float) $request->estimated_amount);
        $this->assertCount(3, $request->quotations()->get());
        $item = $request->items()->firstOrFail();
        $this->assertEquals(1500, (float) $item->total_price);

        Queue::assertPushed(EvaluateQuotationJob::class, function ($job) use ($request) {
            return (int) $job->procurementRequestId === (int) $request->getKey();
        });

        $submission = $this->submitPayload($request, 1); // RM1,600 offer.
        $this->post($this->submitUrl($request), $submission)
            ->assertRedirect(route('ptj.procurement.index'))
            ->assertSessionHas('success');

        $request->refresh();
        $this->assertSame('Pending_Verifier', $request->request_status);
        $this->assertEquals(1600, (float) $request->budget_reservation_amount);
        $this->assertEquals(1600, (float) $data['budget']->fresh()->reserved_amount);
        $this->assertEquals(0, (float) $data['budget']->fresh()->used_amount);

        // A second submission must not reserve the same budget again.
        $this->post($this->submitUrl($request), $submission)
            ->assertSessionHasErrors('request_status');

        $this->assertSame('Pending_Verifier', $request->fresh()->request_status);
        $this->assertEquals(1600, (float) $data['budget']->fresh()->reserved_amount);
        $this->assertEquals(1600, (float) $request->fresh()->budget_reservation_amount);
    }

    public function test_mandatory_title_is_rejected_at_backend(): void
    {
        $data = $this->scenario();
        $payload = $this->payload($data);
        $payload['request_title'] = '';

        $this->actingAs($data['staff'])->post($this->storeUrl(), $payload)
            ->assertSessionHasErrors('request_title');

        $this->assertNoDraftWasSaved($data);
        // This proves server-side enforcement, not that the browser displays
        // visible validation feedback. DEF-001 still needs manual confirmation.
    }
}

<?php

namespace Tests\Feature;

use App\Http\Controllers\ProcurementController;
use App\Jobs\EvaluateQuotationJob;
use App\Models\AiRecommendation;
use App\Models\ProcurementRequest;
use App\Models\PtjBudget;
use App\Models\PtjDepartment;
use App\Models\User;
use App\Models\Vendor;
use App\Services\AiEvaluationService;
use Gemini\Laravel\Facades\Gemini;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;
use Throwable;

/**
 * Controlled UCPMS AI integration tests.
 *
 * The application controller and AI service are real. The Gemini boundary,
 * queued dispatch and file disks are faked. No external API request is made.
 */
class AIQuotationEvaluationTest extends TestCase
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
            $this->markTestSkipped('The actual connected database is not ucpms_testing.');
        }

        DB::beginTransaction();
        $this->transactionStarted = true;

        Queue::fake();
        Storage::fake('public');
        Storage::fake('local');

        // Install a fail-safe fake even before a draft is created.
        $this->fakeGemini(new RuntimeException('Mock Gemini response not configured.'));
    }

    protected function tearDown(): void
    {
        if ($this->transactionStarted) {
            DB::rollBack();
        }

        parent::tearDown();
    }

    /**
     * Replace the Gemini facade's client with a small recording fake.
     * This avoids making assumptions about SDK response constructors.
     */
    private function fakeGemini(string|Throwable $outcome, ?callable $observe = null): object
    {
        $client = new class($outcome, $observe) {
            public array $prompts = [];
            public array $models = [];
            public ?string $observedStatus = null;
            private $observe;

            public function __construct(private string|Throwable $outcome, ?callable $observe)
            {
                $this->observe = $observe;
            }

            public function generativeModel(string $model): self
            {
                $this->models[] = $model;
                return $this;
            }

            public function withSystemInstruction($instruction): self
            {
                return $this;
            }

            public function withGenerationConfig($config): self
            {
                return $this;
            }

            public function generateContent(string $prompt): object
            {
                $this->prompts[] = $prompt;

                if ($this->observe !== null) {
                    $this->observedStatus = ($this->observe)();
                }

                if ($this->outcome instanceof Throwable) {
                    throw $this->outcome;
                }

                return new class($this->outcome) {
                    public function __construct(private string $body)
                    {
                    }

                    public function text(): string
                    {
                        return $this->body;
                    }
                };
            }
        };

        Gemini::swap($client);

        return $client;
    }

    /**
     * Create a genuine Draft through ProcurementController::store().
     * Route URLs are resolved by controller action rather than guessed names.
     */
    private function createDraft(): array
    {
        $suffix = bin2hex(random_bytes(4));

        $department = PtjDepartment::create([
            'department_name' => 'Private AI Test Department ' . $suffix,
            'department_code' => 'A' . $suffix,
            'is_active' => true,
        ]);

        $staff = User::create([
            'staff_id' => 'AI' . $suffix,
            'user_name' => 'Private AI Test Staff ' . $suffix,
            'email' => 'ai' . $suffix . '@example.test',
            'role' => 'ptj',
            'ptj_id' => $department->getKey(),
            'password' => 'password123',
            'is_active' => true,
        ]);

        $budget = PtjBudget::create([
            'ptj_id' => $department->getKey(),
            'budget_year' => now()->year,
            'allocated_amount' => 100000,
            'used_amount' => 0,
            'reserved_amount' => 0,
        ]);

        // Four distinct suppliers so the test also verifies 4+ quotation support.
        $criteria = [
            [1200, 12, 10, '30 days'],
            [1400, 24, 5, '30 days'],
            [1550, 24, 7, '60 days'],
            [1600, 36, 3, '60 days'],
        ];

        $vendors = [];
        $quotations = [];

        foreach ($criteria as $index => [$amount, $warranty, $leadTime, $terms]) {
            $vendor = Vendor::create([
                'company_name' => 'Private AI Supplier ' . $suffix . '-' . $index,
                'ssm_number' => 'SSM' . $suffix . $index,
                'mof_number' => 'MOF' . $suffix . $index,
                'bank_account' => 'BANK' . $suffix . $index,
                'vendor_rating' => 0,
            ]);

            $vendors[] = $vendor;
            $quotations[] = [
                'vendor_id' => $vendor->getKey(),
                'quotation_reference_number' => 'PRIVATE-QUOTE-' . $suffix . '-' . $index,
                'quotation_date' => today()->toDateString(),
                'total_amount' => $amount,
                'warranty_period' => $warranty,
                'delivery_lead_time' => $leadTime,
                'payment_terms' => $terms,
                'quotation_file' => UploadedFile::fake()->create(
                    'private-quotation-' . $index . '.pdf', 20, 'application/pdf'
                ),
            ];
        }

        $title = 'Private AI Request ' . $suffix;

        $this->actingAs($staff)->post(
            action([ProcurementController::class, 'store']),
            [
                'request_title' => $title,
                'request_description' => 'Private test request description ' . $suffix,
                'items' => [[
                    'item_name' => 'Test equipment',
                    'item_description' => 'Test item only',
                    'quantity' => 3,
                    'unit_price' => 500,
                ]],
                'quotations' => $quotations,
            ]
        )->assertRedirect(route('ptj.procurement.index'))
            ->assertSessionHas('success');

        $request = ProcurementRequest::where('user_id', $staff->getKey())
            ->where('request_title', $title)
            ->firstOrFail();

        $quotes = $request->quotations()->orderBy('quotation_id')->get();

        $this->assertCount(4, $quotes);
        $this->assertSame('Draft', $request->request_status);
        $this->assertEquals(1500, (float) $request->estimated_amount);
        $this->assertEquals(0, (float) $budget->fresh()->reserved_amount);

        return compact('department', 'staff', 'budget', 'request', 'quotes', 'vendors', 'criteria');
    }

    private function recommendation(ProcurementRequest $request): AiRecommendation
    {
        return AiRecommendation::where('procurement_request_id', $request->getKey())
            ->firstOrFail();
    }

    private function executeEvaluation(ProcurementRequest $request): void
    {
        (new EvaluateQuotationJob((int) $request->getKey()))
            ->handle(app(AiEvaluationService::class));
    }

    private function assertNoRecommendation(ProcurementRequest $request, string $status): void
    {
        $result = $this->recommendation($request);

        $this->assertSame($status, $result->api_status);
        $this->assertNull($result->recommended_quotation_id);
        $this->assertNull($result->justification_text);
    }

    private function assertManualSubmissionWorks(array $data): void
    {
        $request = $data['request'];
        $staff = $data['staff'];
        $budget = $data['budget'];
        $selected = $data['quotes'][3];
        $justification = 'Manually compared price, warranty, delivery and payment terms.';

        $this->actingAs($staff)->get(route('ptj.procurement.evaluate', $request->getKey()))
            ->assertOk();

        $this->post(action([ProcurementController::class, 'submitToVerifier'], [$request->getKey()]), [
            'proposed_quotation_id' => $selected->getKey(),
            'selection_justification' => $justification,
        ])->assertRedirect(route('ptj.procurement.index'))
            ->assertSessionHas('success');

        $request->refresh();

        $this->assertSame('Pending_Verifier', $request->request_status);
        $this->assertEquals($selected->getKey(), $request->proposed_quotation_id);
        $this->assertSame($justification, $request->selection_justification);
        $this->assertNull($request->selected_quotation_id);
        $this->assertNull($request->approved_amount);
        // Final routing reservation is max(estimate RM1500, proposal RM1600).
        $this->assertEquals(1600, (float) $request->budget_reservation_amount);
        $this->assertEquals(1600, (float) $budget->fresh()->reserved_amount);
        $this->assertEquals(0, (float) $budget->fresh()->used_amount);
    }

    public function test_draft_queues_evaluation_and_sends_only_anonymous_quotation_criteria(): void
    {
        $data = $this->createDraft();
        $request = $data['request'];
        $quotes = $data['quotes'];

        $pending = $this->recommendation($request);
        $this->assertSame('Pending', $pending->api_status);
        $this->assertNull($pending->recommended_quotation_id);

        Queue::assertPushed(EvaluateQuotationJob::class, function ($job) use ($request) {
            return (int) $job->procurementRequestId === (int) $request->getKey();
        });

        $response = json_encode([
            'recommended_vendor_code' => 'Vendor B',
            'justification' => 'Vendor B balances price, warranty and delivery time.',
        ], JSON_THROW_ON_ERROR);

        $fake = $this->fakeGemini($response, function () use ($request) {
            return $this->recommendation($request)->api_status;
        });

        $this->executeEvaluation($request);

        $this->assertCount(1, $fake->prompts);
        $this->assertSame('Processing', $fake->observedStatus);
        $this->assertSame([config('gemini.model', 'gemini-3.6-flash')], $fake->models);

        $parts = explode("Quotation data:\n", $fake->prompts[0], 2);
        $this->assertCount(2, $parts);
        $this->assertSame("Evaluate the following anonymized quotations for Best Value for Money.\n\n", $parts[0]);

        $payload = json_decode($parts[1], true, 512, JSON_THROW_ON_ERROR);

        $expected = [];
        foreach ($data['criteria'] as $index => [$amount, $warranty, $leadTime, $terms]) {
            $expected[] = [
                'vendor_code' => 'Vendor ' . chr(65 + $index),
                'total_quoted_amount_rm' => $amount,
                'warranty_period_months' => $warranty,
                'delivery_lead_time_days' => $leadTime,
                'payment_terms_text' => $terms,
            ];
        }

        // Exact allowlist: no additional fields, real vendor names, IDs,
        // staff information, department information, budgets or file paths.
        $this->assertSame(['quotation_count' => 4, 'quotations' => $expected], $payload);
        $this->assertStringNotContainsString($data['staff']->email, $fake->prompts[0]);
        $this->assertStringNotContainsString($data['department']->department_name, $fake->prompts[0]);
        $this->assertStringNotContainsString($request->request_title, $fake->prompts[0]);

        foreach ($data['vendors'] as $vendor) {
            $this->assertStringNotContainsString($vendor->company_name, $fake->prompts[0]);
            $this->assertStringNotContainsString($vendor->ssm_number, $fake->prompts[0]);
            $this->assertStringNotContainsString($vendor->bank_account, $fake->prompts[0]);
        }

        $saved = $this->recommendation($request);
        $this->assertSame('Completed', $saved->api_status);
        $this->assertEquals($pending->getKey(), $saved->getKey());
        $this->assertEquals($quotes[1]->getKey(), $saved->recommended_quotation_id);
        $this->assertSame('Vendor B balances price, warranty and delivery time.', $saved->justification_text);
        $this->assertEquals(1, AiRecommendation::where('procurement_request_id', $request->getKey())->count());
        $this->assertSame('Draft', $request->fresh()->request_status);
        $this->assertNull($request->fresh()->proposed_quotation_id);
        $this->assertNull($request->fresh()->selected_quotation_id);
        $this->assertEquals(0, (float) $data['budget']->fresh()->reserved_amount);
    }

    public function test_ai_failure_allows_manual_vendor_selection_and_submission(): void
    {
        $data = $this->createDraft();
        $fake = $this->fakeGemini(new RuntimeException('Mock Gemini invalid credentials.'));

        $this->executeEvaluation($data['request']);

        $this->assertCount(1, $fake->prompts);
        $this->assertNoRecommendation($data['request'], 'Failed');
        $this->assertSame('Draft', $data['request']->fresh()->request_status);

        $this->assertManualSubmissionWorks($data);
        $this->assertNoRecommendation($data['request'], 'Failed');
    }

    public function test_ai_timeout_allows_manual_vendor_selection_and_submission(): void
    {
        $data = $this->createDraft();
        $fake = $this->fakeGemini(new RuntimeException('Mock Gemini request timed out.'));

        $this->executeEvaluation($data['request']);

        $this->assertCount(1, $fake->prompts);
        $this->assertNoRecommendation($data['request'], 'Timeout');
        $this->assertSame('Draft', $data['request']->fresh()->request_status);

        $this->assertManualSubmissionWorks($data);
        $this->assertNoRecommendation($data['request'], 'Timeout');
    }

    public function test_invalid_ai_responses_are_rejected_and_old_recommendation_is_cleared(): void
    {
        $data = $this->createDraft();
        $request = $data['request'];

        $this->fakeGemini(json_encode([
            'recommended_vendor_code' => 'Vendor A',
            'justification' => 'Mock valid prior recommendation.',
        ], JSON_THROW_ON_ERROR));
        $this->executeEvaluation($request);
        $old = $this->recommendation($request);
        $this->assertSame('Completed', $old->api_status);

        $invalidResponses = [
            'not-json',
            '{"recommended_vendor_code":"Vendor Z","justification":"Unknown vendor"}',
            '{"recommended_vendor_code":"Vendor A","justification":"   "}',
            '{"recommended_vendor_code":"Vendor A"}',
        ];

        foreach ($invalidResponses as $response) {
            $fake = $this->fakeGemini($response);
            $this->executeEvaluation($request);

            $this->assertCount(1, $fake->prompts);
            $this->assertNoRecommendation($request, 'Failed');
            $this->assertEquals($old->getKey(), $this->recommendation($request)->getKey());
            $this->assertSame('Draft', $request->fresh()->request_status);
        }
    }

    public function test_temporary_ai_failure_is_retryable_and_final_job_failure_is_recorded(): void
    {
        $data = $this->createDraft();
        $request = $data['request'];
        $job = new EvaluateQuotationJob((int) $request->getKey());

        $this->assertSame(3, $job->tries);
        $this->assertSame([15, 30], $job->backoff());
        $this->assertSame(75, $job->timeout);
        $this->assertTrue($job->failOnTimeout);

        $exception = new RuntimeException('Mock Gemini 503 overloaded.');
        $fake = $this->fakeGemini($exception);

        try {
            $job->handle(app(AiEvaluationService::class));
            $this->fail('The temporary failure should be rethrown to enable retry.');
        } catch (RuntimeException $actual) {
            $this->assertSame($exception, $actual);
        }

        $this->assertCount(1, $fake->prompts);
        $this->assertNoRecommendation($request, 'Pending');

        // Simulate Laravel invoking the failure callback after exhausting retries.
        // This does not wait for actual queue-worker delays.
        $job->failed($exception);

        $this->assertNoRecommendation($request, 'Failed');
        $this->assertSame('Draft', $request->fresh()->request_status);
    }

    public function test_stale_job_does_not_evaluate_a_request_after_approval(): void
    {
        $data = $this->createDraft();
        $request = $data['request'];

        // Simulate a stale queued job arriving after the approval workflow moved on.
        $request->update(['request_status' => 'Approved_KJ']);

        $fake = $this->fakeGemini(json_encode([
            'recommended_vendor_code' => 'Vendor A',
            'justification' => 'This response must never be requested.',
        ], JSON_THROW_ON_ERROR));

        $this->executeEvaluation($request);

        $this->assertCount(0, $fake->prompts);
        $this->assertSame('Approved_KJ', $request->fresh()->request_status);
        $this->assertNoRecommendation($request, 'Pending');
    }
}

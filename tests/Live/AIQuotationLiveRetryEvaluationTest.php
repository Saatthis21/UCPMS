<?php

namespace Tests\Live;

use App\Http\Controllers\ProcurementController;
use App\Jobs\EvaluateQuotationJob;
use App\Models\AiRecommendation;
use App\Models\ProcurementRequest;
use App\Models\PtjBudget;
use App\Models\PtjDepartment;
use App\Models\User;
use App\Models\Vendor;
use App\Services\AiEvaluationService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use Throwable;

/**
 * Opt-in, live UCPMS quotation evaluation. Not part of the ordinary test suite.
 * Run only with the dedicated ucpms_testing database and a configured Gemini key.
 */
class AIQuotationLiveRetryEvaluationTest extends TestCase
{
    private const CONSISTENCY_CASES = ['AI-02', 'AI-09', 'AI-15'];

    // [price in RM, warranty in months, delivery in days, payment terms in days].
    // Expected vendors: researcher-confirmed BEFORE executing this file.
    private const SCENARIOS = [
        'AI-01' => ['quotes' => [[14500,24,7,30],[15000,12,14,30],[16000,12,21,30]], 'expected' => 'A'],
        'AI-02' => ['quotes' => [[15000,12,14,30],[15000,36,14,30],[15000,24,14,30]], 'expected' => 'B'],
        'AI-03' => ['quotes' => [[8800,24,14,30],[8800,24,10,30],[8800,24,5,30]], 'expected' => 'C'],
        'AI-04' => ['quotes' => [[7200,12,14,30],[7000,12,14,30],[6800,12,14,30]], 'expected' => 'C'],
        'AI-05' => ['quotes' => [[9500,12,14,30],[9400,36,14,30],[9600,24,14,30]], 'expected' => 'B'],
        'AI-06' => ['quotes' => [[13900,24,7,30],[14000,24,14,30],[14200,24,21,30]], 'expected' => 'A'],
        'AI-07' => ['quotes' => [[18000,24,14,30],[18000,12,10,30],[18000,36,7,30]], 'expected' => 'C'],
        'AI-08' => ['quotes' => [[24500,24,14,30],[24000,36,10,30],[24900,12,21,30]], 'expected' => 'B'],
        'AI-09' => ['quotes' => [[9990,12,14,30],[9995,12,14,30],[10000,12,14,30]], 'expected' => 'A'],
        'AI-10' => ['quotes' => [[12000,24,14,30],[11000,24,14,30],[7500,24,14,30]], 'expected' => 'C'],
        'AI-11' => ['quotes' => [[20000,24,14,30],[19990,24,14,30],[20010,24,14,30]], 'expected' => 'B'],
        'AI-12' => ['quotes' => [[49500,36,10,30],[49999,24,14,30],[50000,12,21,30]], 'expected' => 'A'],
        'AI-13' => ['quotes' => [[12550,12,14,30],[12500,12,13,30],[12550,12,13,30]], 'expected' => 'B'],
        'AI-14' => ['quotes' => [[17000,24,14,30],[17000,24,14,60],[17000,24,14,45]], 'expected' => 'B'],
        'AI-15' => ['quotes' => [[34500,24,14,30],[34900,12,21,45],[34000,36,7,60]], 'expected' => 'C'],
    ];

    public function test_live_controlled_quotation_evaluation_with_retries(): void
    {
        if (getenv('UCPMS_LIVE_AI_EVALUATION') !== '1') {
            $this->markTestSkipped('Live Gemini evaluation is opt-in.');
        }

        $this->assertTrue(app()->environment('testing'), 'Must run in testing environment.');
        $this->assertSame('mysql', config('database.default'));
        $this->assertSame('ucpms_testing', config('database.connections.mysql.database'));
        $actualDatabase = DB::selectOne('SELECT DATABASE() AS database_name');
        $this->assertSame('ucpms_testing', $actualDatabase->database_name, 'Unsafe database; aborted.');

        // Check the standard Gemini config key when the installed config exposes it.
        // Never print or export the credential.
        if (config()->has('gemini.api_key')) {
            $key = config('gemini.api_key');
            $this->assertTrue(is_string($key) && trim($key) !== '', 'Configure Gemini API credentials in the testing environment.');
            unset($key);
        }

        // Keep the same model and the already implemented production retry policy.
        // Stop before calling the API if either differs from the initial evaluation.
        $this->assertSame('gemini-3.5-flash-lite', config('gemini.model'),
            'The supplementary evaluation must use the same model as the initial evaluation.');
        $policy = new EvaluateQuotationJob(0);
        $this->assertSame(3, $policy->tries);
        $this->assertSame([15, 30], $policy->backoff());
        $maxAttempts = $policy->tries;
        $backoff = $policy->backoff();

        // Disable queued dispatch from fixture creation ONLY. We explicitly execute
        // the real job handler below. Gemini is never faked or swapped.
        Queue::fake();
        Storage::fake('public');
        Storage::fake('local');

        $directory = storage_path('app/ai-live-retry-evaluation/' . now()->format('Ymd-His') . '-' . bin2hex(random_bytes(3)));
        if (!mkdir($directory, 0750, true) && !is_dir($directory)) {
            $this->fail('Unable to create evaluation output folder.');
        }

        $metadata = [
            'started_at' => now()->toIso8601String(),
            'model' => config('gemini.model'),
            'database' => $actualDatabase->database_name,
            'job_execution' => 'Real EvaluateQuotationJob::handle, synchronously invoked with the existing three-attempt and 15/30-second backoff policy reproduced in the harness. No actual queue worker, queue scheduling time or worker timeout enforcement.',
            'evaluation_type' => 'Supplementary retry-aware evaluation; initial single-attempt results retained.',
            'maximum_attempts_per_execution' => $maxAttempts,
            'retry_backoff_seconds' => $backoff,
            'latency' => 'Wall-clock evaluation completion time including retries and retry waits; fixture creation and inter-run pauses excluded. Each individual attempt is also timed and recorded separately.',
            'payment_reference_assumption' => 'For AI-14 and AI-15, longer explicitly stated payment periods are assumed favourable, all else equal.',
            'reference_type' => 'Researcher-confirmed controlled reference outcomes; not expert validation.',
            'accuracy_target_matches' => 13,
            'accuracy_total' => 15,
            'consistency_cases' => self::CONSISTENCY_CASES,
            'price_unit' => 'RM',
            'warranty_unit' => 'months',
            'delivery_unit' => 'days',
            'payment_terms_unit' => 'days (sent as explicit literal text)',
            'service_sha256' => hash_file('sha256', app_path('Services/AiEvaluationService.php')),
            'job_sha256' => hash_file('sha256', app_path('Jobs/EvaluateQuotationJob.php')),
            'scenarios' => self::SCENARIOS,
        ];
        $this->saveJson($directory . '/dataset.json', $metadata);
        echo PHP_EOL . "LIVE AI RETRY EVALUATION | model: " . $metadata['model'] . PHP_EOL;
        echo "Output: " . $directory . PHP_EOL;

        $csv = fopen($directory . '/results.csv', 'x');
        if ($csv === false) {
            $this->fail('Unable to create result CSV.');
        }
        fputcsv($csv, ['scenario', 'run', 'expected_vendor', 'actual_vendor', 'api_status', 'matched', 'latency_seconds', 'error_class', 'attempt_count', 'first_attempt_status', 'first_attempt_latency_seconds', 'final_attempt_latency_seconds'], ',', '"', '');

        $records = [];
        DB::beginTransaction();
        try {
            $fixture = $this->createDraft();
            $request = $fixture['request'];
            $quotes = $fixture['quotes'];

            // First run of all 15 cases: accuracy and latency.
            // Two additional runs of three preselected cases: consistency.
            $schedule = [];
            foreach (array_keys(self::SCENARIOS) as $id) {
                $schedule[] = [$id, 1];
            }
            foreach ([2, 3] as $run) {
                foreach (self::CONSISTENCY_CASES as $id) {
                    $schedule[] = [$id, $run];
                }
            }

            foreach ($schedule as $position => [$id, $run]) {
                $case = self::SCENARIOS[$id];

                // Reuse ONLY the isolated draft fixture, not an operational request.
                // Directly set the four evaluation inputs to avoid exercising unrelated
                // request-submission/budget validations during this evaluation.
                foreach ($case['quotes'] as $index => [$price, $warranty, $delivery, $terms]) {
                    $quotes[$index]->forceFill([
                        'total_amount' => $price,
                        'warranty_period' => $warranty,
                        'delivery_lead_time' => $delivery,
                        'payment_terms' => $terms . ' days',
                    ])->save();
                }

                $request->refresh();
                $this->assertSame('Draft', $request->request_status);
                app(AiEvaluationService::class)->prepareForEvaluation($request);

                $errorClass = '';
                $attempts = [];
                $started = hrtime(true);
                $job = new EvaluateQuotationJob((int) $request->getKey());

                for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
                    $error = null;
                    $errorClass = '';
                    $attemptStarted = hrtime(true);
                    try {
                        // Real job handler and real Gemini service. No mocked AI.
                        $job->handle(app(AiEvaluationService::class));
                    } catch (Throwable $caught) {
                        $error = $caught;
                        $errorClass = get_class($caught);
                    }

                    $result = AiRecommendation::where('procurement_request_id', $request->getKey())->firstOrFail();
                    $attemptSeconds = round((hrtime(true) - $attemptStarted) / 1e9, 4);

                    // The existing service leaves retryable failures Pending and
                    // rethrows them to the worker. Never retry a valid answer,
                    // a mismatch, or a terminal service failure.
                    $retryable = $error !== null && $result->api_status === 'Pending'
                        && $error instanceof \Gemini\Exceptions\ErrorException;
                    $willRetry = $retryable && $attempt < $maxAttempts;
                    $wait = $willRetry ? $backoff[$attempt - 1] : 0;
                    $attemptRecord = [
                        'scenario' => $id,
                        'run' => $run,
                        'attempt' => $attempt,
                        'api_status' => $result->api_status,
                        'latency_seconds' => $attemptSeconds,
                        'error_class' => $errorClass,
                        'retry_scheduled' => $willRetry,
                        'retry_wait_seconds' => $wait,
                    ];
                    $attempts[] = $attemptRecord;

                    // Preserve even failed attempts as separate evidence.
                    // Raw exception messages are excluded to protect credentials.
                    if (file_put_contents($directory . '/attempts.jsonl', json_encode($attemptRecord, JSON_THROW_ON_ERROR) . PHP_EOL, FILE_APPEND | LOCK_EX) === false) {
                        $this->fail('Unable to persist attempt record; remaining calls stopped.');
                    }

                    printf("%s Run %d Attempt %d/%d | %s | %.3f s%s\n",
                        $id, $run, $attempt, $maxAttempts, $result->api_status,
                        $attemptSeconds, $willRetry ? " | Retry in {$wait}s" : '');

                    // Unexpected thrown errors are not silently treated as
                    // retryable Gemini overload; stop the run for investigation.
                    if ($error !== null && !$retryable) {
                        throw $error;
                    }

                    if ($willRetry) {
                        sleep($wait);
                        continue;
                    }

                    if ($retryable) {
                        // Reproduce the existing job's exhausted-attempt callback.
                        $job->failed($error);
                        $result->refresh();
                    }
                    break;
                }

                $seconds = round((hrtime(true) - $started) / 1e9, 4);
                $actual = null;

                if ($result->api_status === 'Completed' && $errorClass === '') {
                    foreach ($quotes as $index => $quote) {
                        if ((string) $quote->getKey() === (string) $result->recommended_quotation_id) {
                            $actual = chr(65 + $index);
                            break;
                        }
                    }
                }

                $record = [
                    'scenario' => $id,
                    'run' => $run,
                    'expected_vendor' => $case['expected'],
                    'actual_vendor' => $actual,
                    'api_status' => $result->api_status,
                    'matched' => $actual !== null && $actual === $case['expected'],
                    'latency_seconds' => $seconds,
                    'error_class' => $errorClass,
                    'attempt_count' => count($attempts),
                    'first_attempt_status' => $attempts[0]['api_status'],
                    'first_attempt_latency_seconds' => $attempts[0]['latency_seconds'],
                    'final_attempt_latency_seconds' => $attempts[count($attempts) - 1]['latency_seconds'],
                    'attempts' => $attempts,
                    'justification' => $actual !== null ? $result->justification_text : null,
                ];
                $records[] = $record;
                fputcsv($csv, [
                    $id, $run, $record['expected_vendor'], $actual ?? '',
                    $record['api_status'], $record['matched'] ? 'Yes' : 'No',
                    $seconds, $errorClass, $record['attempt_count'],
                    $record['first_attempt_status'], $record['first_attempt_latency_seconds'],
                    $record['final_attempt_latency_seconds'],
                ], ',', '"', '');
                fflush($csv);
                // Persist each completed execution before the next API call.
                if (file_put_contents($directory . '/runs.jsonl', json_encode($record, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE) . PHP_EOL, FILE_APPEND | LOCK_EX) === false) {
                    $this->fail('Unable to persist execution record; remaining calls stopped.');
                }

                printf("%s Run %d | Expected %s | Actual %s | %s | %.3f s | %s\n",
                    $id, $run, $case['expected'], $actual ?? '--',
                    $record['api_status'], $seconds,
                    $actual === null ? 'NO VALID RECOMMENDATION' : ($record['matched'] ? 'MATCH' : 'MISMATCH'));

                if ($position < count($schedule) - 1) {
                    sleep(3); // fixed inter-run pause; not included in latency
                }
            }

            // Verify the benchmark has not transitioned procurement or reserved funds.
            $this->assertSame('Draft', $request->fresh()->request_status);
            $this->assertEquals(0, (float) $fixture['budget']->fresh()->reserved_amount);
            $this->assertEquals(0, (float) $fixture['budget']->fresh()->used_amount);
            $this->assertCount(21, $records);

            $summary = $this->summarize($records, $metadata);
            $this->saveJson($directory . '/summary.json', $summary);

            echo PHP_EOL . '===== LIVE AI RETRY EVALUATION SUMMARY =====' . PHP_EOL;
            printf("Accuracy: %d/15 (%.2f%%); target >= 13/15: %s\n",
                $summary['accuracy']['matched'], $summary['accuracy']['agreement_percent'],
                $summary['accuracy']['target_met'] ? 'MET' : 'NOT MET');
            printf("Valid recommendations in first 15: %d/15\n", $summary['accuracy']['valid_recommendations']);
            printf("Total handler attempts: %d; executions retried: %d; recovered by retry: %d\n",
                $summary['retry']['total_handler_attempts'], $summary['retry']['retried_executions'],
                $summary['retry']['recovered_executions']);
            echo 'Completion latency including retry waits (successful first-run evaluations, seconds): ' .
                json_encode($summary['latency_seconds']) . PHP_EOL;
            echo 'Single successful attempt latency (first-run evaluations, seconds): ' .
                json_encode($summary['successful_final_attempt_latency_seconds']) . PHP_EOL;
            printf("Consistency: %d/3 stable scenarios; %d/3 evaluable\n",
                $summary['consistency']['stable_scenarios'], $summary['consistency']['evaluable_scenarios']);
            echo 'Full files: ' . $directory . PHP_EOL;
            // A PHPUnit PASS here means the harness completed. The AI target is
            // reported explicitly above, even if it was not achieved.
        } finally {
            fclose($csv);
            DB::rollBack();
        }
    }

    private function createDraft(): array
    {
        // Fixture procedure taken from the existing AIQuotationEvaluationTest.
        $suffix = bin2hex(random_bytes(4));
        $department = PtjDepartment::create([
            'department_name' => 'Live AI Test Department ' . $suffix,
            'department_code' => 'A' . $suffix,
            'is_active' => true,
        ]);
        $staff = User::create([
            'staff_id' => 'AI' . $suffix,
            'user_name' => 'Live AI Test Staff ' . $suffix,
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

        // Initial low-value fixture satisfies the existing controller's upload and
        // save validations. Only these synthetic rows are updated for the dataset.
        $quotations = [];
        foreach ([[1200,12,10],[1400,24,5],[1550,24,7]] as $index => [$price,$warranty,$delivery]) {
            $vendor = Vendor::create([
                'company_name' => 'Live AI Supplier ' . $suffix . '-' . $index,
                'ssm_number' => 'SSM' . $suffix . $index,
                'mof_number' => 'MOF' . $suffix . $index,
                'bank_account' => 'BANK' . $suffix . $index,
                'vendor_rating' => 0,
            ]);
            $quotations[] = [
                'vendor_id' => $vendor->getKey(),
                'quotation_reference_number' => 'LIVE-QUOTE-' . $suffix . '-' . $index,
                'quotation_date' => today()->toDateString(),
                'total_amount' => $price,
                'warranty_period' => $warranty,
                'delivery_lead_time' => $delivery,
                'payment_terms' => '30 days',
                'quotation_file' => UploadedFile::fake()->create('live-quotation-' . $index . '.pdf', 20, 'application/pdf'),
            ];
        }

        $title = 'Live AI Evaluation ' . $suffix;
        $this->actingAs($staff)->post(action([ProcurementController::class, 'store']), [
            'request_title' => $title,
            'request_description' => 'Controlled test fixture, not an operational request.',
            'items' => [[
                'item_name' => 'Test equipment',
                'item_description' => 'Controlled test item',
                'quantity' => 3,
                'unit_price' => 500,
            ]],
            'quotations' => $quotations,
        ])->assertRedirect(route('ptj.procurement.index'))->assertSessionHas('success');

        $request = ProcurementRequest::where('user_id', $staff->getKey())
            ->where('request_title', $title)->firstOrFail();
        $quotes = $request->quotations()->orderBy('quotation_id')->get();
        $this->assertCount(3, $quotes);
        $this->assertSame('Draft', $request->request_status);
        $this->assertEquals(1500, (float) $request->estimated_amount);
        $this->assertEquals(0, (float) $budget->fresh()->reserved_amount);
        return compact('request', 'quotes', 'budget');
    }

    private function summarize(array $records, array $metadata): array
    {
        $first = array_values(array_filter($records, fn ($r) => $r['run'] === 1));
        $valid = array_values(array_filter($first, fn ($r) => $r['actual_vendor'] !== null));
        $matches = count(array_filter($first, fn ($r) => $r['matched']));
        $times = array_column($valid, 'latency_seconds');
        $attemptTimes = array_column($valid, 'final_attempt_latency_seconds');

        $consistency = [];
        foreach (self::CONSISTENCY_CASES as $id) {
            $runs = array_values(array_filter($records, fn ($r) => $r['scenario'] === $id));
            $vendors = array_column($runs, 'actual_vendor');
            $evaluable = count($vendors) === 3 && !in_array(null, $vendors, true);
            $consistency[$id] = [
                'recommendations' => $vendors,
                'evaluable' => $evaluable,
                'stable' => $evaluable ? count(array_unique($vendors)) === 1 : null,
                'all_match_reference' => $evaluable ? count(array_filter($runs, fn ($r) => $r['matched'])) === 3 : null,
            ];
        }

        return [
            'started_at' => $metadata['started_at'],
            'finished_at' => now()->toIso8601String(),
            'model' => $metadata['model'],
            'evaluation_type' => $metadata['evaluation_type'],
            'total_executions' => count($records),
            'retry' => [
                'maximum_attempts_per_execution' => $metadata['maximum_attempts_per_execution'],
                'backoff_seconds' => $metadata['retry_backoff_seconds'],
                'total_handler_attempts' => array_sum(array_column($records, 'attempt_count')),
                'retried_executions' => count(array_filter($records, fn ($r) => $r['attempt_count'] > 1)),
                'recovered_executions' => count(array_filter($records, fn ($r) => $r['attempt_count'] > 1 && $r['actual_vendor'] !== null)),
                'first_attempt_completed_initial_scenarios' => count(array_filter($first, fn ($r) => $r['first_attempt_status'] === 'Completed')),
            ],
            'valid_recommendations_all_runs' => count(array_filter($records, fn ($r) => $r['actual_vendor'] !== null)),
            'accuracy' => [
                'matched' => $matches,
                'planned_scenarios' => 15,
                'valid_recommendations' => count($valid),
                'unavailable_recommendations' => 15 - count($valid),
                'agreement_percent' => round($matches / 15 * 100, 2),
                'agreement_among_valid_percent' => count($valid) ? round($matches / count($valid) * 100, 2) : null,
                'target_met' => $matches >= 13,
            ],
            'latency_seconds' => [
                'successful_first_run_count' => count($times),
                'minimum' => $times ? min($times) : null,
                'maximum' => $times ? max($times) : null,
                'average' => $times ? round(array_sum($times) / count($times), 4) : null,
            ],
            'successful_final_attempt_latency_seconds' => [
                'successful_first_run_count' => count($attemptTimes),
                'minimum' => $attemptTimes ? min($attemptTimes) : null,
                'maximum' => $attemptTimes ? max($attemptTimes) : null,
                'average' => $attemptTimes ? round(array_sum($attemptTimes) / count($attemptTimes), 4) : null,
            ],
            'consistency' => [
                'planned_scenarios' => 3,
                'evaluable_scenarios' => count(array_filter($consistency, fn ($row) => $row['evaluable'])),
                'stable_scenarios' => count(array_filter($consistency, fn ($row) => $row['stable'] === true)),
                'cases' => $consistency,
            ],
        ];
    }

    private function saveJson(string $path, array $data): void
    {
        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
        if (file_put_contents($path, $json . PHP_EOL, LOCK_EX) === false) {
            $this->fail('Could not write evaluation output: ' . basename($path));
        }
    }
}

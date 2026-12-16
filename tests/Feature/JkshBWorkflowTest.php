<?php

namespace Tests\Feature;

use App\Models\Approval;
use App\Models\JkshBDecision;
use App\Models\ProcurementRequest;
use App\Models\PtjBudget;
use App\Models\PtjDepartment;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorQuotation;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Run against a DISPOSABLE MySQL testing database, after the JKSH migration.
 * Uses transactions to roll back all database changes (no refresh/migrate here).
 * phpunit.xml's SQLite default is intentionally skipped because the existing
 * UCPMS migrations use MySQL ENUM and SHOW COLUMNS.
 */
class JkshBWorkflowTest extends TestCase
{
    private bool $startedTransaction = false;

    protected function setUp(): void
    {
        parent::setUp();

        if (DB::connection()->getDriverName() !== 'mysql') {
            $this->markTestSkipped('JKSH B integration tests require isolated MySQL.');
        }

        if (!Schema::hasTable('jksh_b_decisions')) {
            $this->markTestSkipped('Apply the reviewed JKSH B migration to the TEST database first.');
        }

        DB::beginTransaction();
        $this->startedTransaction = true;
        Storage::fake('local');
        Storage::fake('public');
    }

    protected function tearDown(): void
    {
        if ($this->startedTransaction) {
            DB::rollBack();
        }
        parent::tearDown();
    }

    private function scenario(int $estimate = 19000, int $quoteAmount = 21000): array
    {
        $suffix = substr(bin2hex(random_bytes(5)), 0, 9);
        $dept = PtjDepartment::create([
            'department_name' => 'JKSH Test ' . $suffix,
            'department_code' => 'J' . $suffix,
            'is_active' => true,
        ]);
        $ptj = User::create([
            'ptj_id' => $dept->ptj_id, 'staff_id' => 'P' . $suffix,
            'user_name' => 'PTJ test', 'email' => 'p' . $suffix . '@example.test',
            'role' => 'ptj', 'password' => 'password123', 'is_active' => true,
        ]);
        $kj = User::create([
            'ptj_id' => $dept->ptj_id, 'staff_id' => 'K' . $suffix,
            'user_name' => 'KJ test', 'email' => 'k' . $suffix . '@example.test',
            'role' => 'kj', 'password' => 'password123', 'is_active' => true,
        ]);
        $secretary = User::create([
            'ptj_id' => null, 'staff_id' => 'U' . $suffix,
            'user_name' => 'Urus Setia test', 'email' => 'u' . $suffix . '@example.test',
            'role' => 'urus_setia', 'password' => 'password123', 'is_active' => true,
        ]);
        $treasury = User::create([
            'ptj_id' => null, 'staff_id' => 'B' . $suffix,
            'user_name' => 'Bendahari test', 'email' => 'b' . $suffix . '@example.test',
            'role' => 'bendahari', 'password' => 'password123', 'is_active' => true,
        ]);
        $budget = PtjBudget::create([
            'ptj_id' => $dept->ptj_id, 'budget_year' => now()->year,
            'allocated_amount' => 100000, 'used_amount' => 0,
            'reserved_amount' => max($estimate, $quoteAmount),
        ]);
        $vendor = Vendor::create([
            'company_name' => 'Vendor ' . $suffix,
            'ssm_number' => 'SSM' . $suffix,
            'mof_number' => 'MOF' . $suffix,
            'bank_account' => 'TEST' . $suffix,
            'vendor_rating' => 0,
        ]);
        $req = ProcurementRequest::create([
            'ptj_id' => $dept->ptj_id,
            'user_id' => $ptj->user_id,
            'request_title' => 'JKSH B test ' . $suffix,
            'request_description' => 'Official committee decision test',
            'estimated_amount' => $estimate,
            'budget_reservation_amount' => max($estimate, $quoteAmount),
            'approved_amount' => $quoteAmount,
            'request_status' => 'Approved_KJ',
        ]);
        $quote = VendorQuotation::create([
            'procurement_request_id' => $req->getKey(),
            'vendor_id' => $vendor->getKey(),
            'quotation_reference_number' => 'Q-' . $suffix,
            'quotation_date' => today()->toDateString(),
            'total_amount' => $quoteAmount,
            'quotation_file_path' => 'procurement/quotations/' . $suffix . '.pdf',
        ]);
        $req->update(['selected_quotation_id' => $quote->getKey()]);
        Approval::create([
            'procurement_request_id' => $req->getKey(),
            'user_id' => $kj->getKey(),
            'approval_stage' => 'KJ',
            'decision' => 'Approved',
        ]);
        return compact('req', 'quote', 'secretary', 'treasury', 'ptj', 'budget');
    }

    private function payload(VendorQuotation $quote, string $decision = 'Approved'): array
    {
        $fields = [
            'committee_decision' => $decision,
            'decision_reference' => 'JKSHB-MINUTES-2026-01',
            'decision_date' => today()->toDateString(),
            'decision_remarks' => 'Decision from the official JKSH B meeting.',
            'supporting_pdf' => UploadedFile::fake()->create('signed-minutes.pdf', 40, 'application/pdf'),
        ];
        if ($decision === 'Approved_Alternative') {
            $fields['selected_quotation_id'] = $quote->getKey();
        }
        return $fields;
    }

    public function test_bendahari_reuses_existing_approval_views(): void
    {
        ['req' => $req, 'quote' => $quote, 'secretary' => $secretary,
         'treasury' => $treasury, 'ptj' => $ptj] = $this->scenario();

        $this->actingAs($secretary)->post(
            route('urus_setia.jksh-b.record', $req), $this->payload($quote)
        )->assertRedirect();

        $this->actingAs($treasury)
            ->get(route('bendahari.approvals.index'))
            ->assertOk()->assertViewIs('approval.approvalPendingList')
            ->assertSee('Pending JKSH B Verification');
        $this->actingAs($treasury)
            ->get(route('bendahari.approvals.show', $req))
            ->assertOk()->assertViewIs('approval.approvalDetails')
            ->assertSee('Official JKSH B Committee Decision');
        $this->actingAs($ptj)
            ->post(route('bendahari.approvals.jksh.verify', $req))
            ->assertForbidden();
    }

    public function test_higher_value_record_verify_and_keep_lo_unchanged(): void
    {
        ['req' => $req, 'quote' => $quote, 'secretary' => $secretary,
         'treasury' => $treasury, 'budget' => $budget] = $this->scenario();

        $this->actingAs($secretary)
            ->post(route('urus_setia.jksh-b.record', $req), $this->payload($quote))
            ->assertRedirect(route('urus_setia.jksh-b.index'));

        $this->assertDatabaseHas('procurement_requests', [
            'procurement_request_id' => $req->getKey(),
            'request_status' => 'Pending_JKSH_Verification',
        ]);
        $record = JkshBDecision::where('procurement_request_id', $req->getKey())->firstOrFail();
        Storage::disk('local')->assertExists($record->supporting_pdf_path);
        $this->assertSame('Pending', $record->verification_status);
        $this->assertSame($quote->getKey(), $record->selected_quotation_id);
        $this->assertSame('Approved', $record->committee_decision);

        $this->actingAs($treasury)
            ->post(route('bendahari.approvals.jksh.verify', $req))
            ->assertRedirect(route('bendahari.approvals.index'));
        $this->assertDatabaseHas('procurement_requests', [
            'procurement_request_id' => $req->getKey(),
            'request_status' => 'Approved_JKSH',
        ]);
        $this->assertDatabaseHas('jksh_b_decisions', [
            'procurement_request_id' => $req->getKey(),
            'verification_status' => 'Verified',
            'verified_by_user_id' => $treasury->getKey(),
        ]);
        $this->assertDatabaseMissing('local_orders', [
            'procurement_request_id' => $req->getKey(),
        ]);
        $this->assertEquals(21000, (float) $budget->fresh()->reserved_amount);
    }

    public function test_return_resubmit_and_verified_rejection_releases_budget(): void
    {
        ['req' => $req, 'quote' => $quote, 'secretary' => $secretary,
         'treasury' => $treasury, 'budget' => $budget] = $this->scenario();

        $this->actingAs($secretary)
            ->post(route('urus_setia.jksh-b.record', $req), $this->payload($quote))
            ->assertRedirect();
        $this->actingAs($treasury)
            ->post(route('bendahari.approvals.jksh.return', $req), [
                'verification_remarks' => 'Please replace the unsigned meeting minutes.',
            ])->assertRedirect();

        $this->assertDatabaseHas('procurement_requests', [
            'procurement_request_id' => $req->getKey(),
            'request_status' => 'Pending_JKSH_Correction',
        ]);
        $this->actingAs($secretary)
            ->post(route('urus_setia.jksh-b.record', $req), $this->payload($quote, 'Rejected'))
            ->assertRedirect();

        $this->assertSame(1, JkshBDecision::where('procurement_request_id', $req->getKey())->count());
        $this->actingAs($treasury)
            ->post(route('bendahari.approvals.jksh.verify', $req))
            ->assertRedirect();

        $this->assertSame('Rejected_JKSH', $req->fresh()->request_status);
        $this->assertEquals(0, (float) $req->fresh()->budget_reservation_amount);
        $this->assertEquals(0, (float) $budget->fresh()->reserved_amount);
    }


    private function addAlternativeQuote(ProcurementRequest $req, int $amount): VendorQuotation
{
    // Generate a unique reference for each test vendor.
    $suffix = strtoupper(bin2hex(random_bytes(6)));

    $vendor = Vendor::create([
        'company_name' => 'JKSH Alternative ' . $suffix,
        'ssm_number' => 'ALT-' . $suffix,
        'mof_number' => 'ALTMOF-' . $suffix,
        'bank_account' => 'ALT-' . $suffix,
        'vendor_rating' => 0,
    ]);

    return VendorQuotation::create([
        'procurement_request_id' => $req->getKey(),
        'vendor_id' => $vendor->getKey(),
        'quotation_reference_number' => 'ALT-' . $suffix,
        'quotation_date' => today()->toDateString(),
        'total_amount' => $amount,
        'quotation_file_path' => 'procurement/quotations/alternate.pdf',
    ]);
}

    public function test_approved_alternative_updates_final_vendor_and_budget_without_creating_lo(): void
    {
        ['req' => $req, 'quote' => $kjQuote, 'secretary' => $secretary,
         'treasury' => $treasury, 'budget' => $budget] = $this->scenario();

        $official = $this->addAlternativeQuote($req, 24000);
        $this->actingAs($secretary)
            ->post(route('urus_setia.jksh-b.record', $req), $this->payload($official, 'Approved_Alternative'))
            ->assertRedirect();
        // Recording a committee decision does NOT change the selected LO vendor.
        $this->assertEquals($kjQuote->getKey(), $req->fresh()->selected_quotation_id);
        $this->assertEquals(21000, (float) $budget->fresh()->reserved_amount);

        $this->actingAs($treasury)
            ->post(route('bendahari.approvals.jksh.verify', $req))
            ->assertRedirect();

        $fresh = $req->fresh();
        $this->assertSame('Approved_JKSH', $fresh->request_status);
        $this->assertEquals($official->getKey(), $fresh->selected_quotation_id);
        $this->assertEquals(24000, (float) $fresh->approved_amount);
        $this->assertEquals(24000, (float) $fresh->budget_reservation_amount);
        $this->assertEquals(24000, (float) $budget->fresh()->reserved_amount);
        $this->assertEquals(0, (float) $budget->fresh()->used_amount);
        $this->assertDatabaseHas('jksh_b_decisions', [
            'procurement_request_id' => $fresh->getKey(),
            'committee_decision' => 'Approved',
            'selected_quotation_id' => $official->getKey(),
            'verification_status' => 'Verified',
        ]);
        $this->assertDatabaseMissing('local_orders', ['procurement_request_id' => $fresh->getKey()]);
    }

    public function test_cheaper_alternative_keeps_original_higher_value_lo_approval_path(): void
    {
        // Originally routed to JKSH B by a RM21,000 KJ quotation, even though
        // estimate is RM19,000 and committee chooses RM20,000.
        ['req' => $req, 'quote' => $kjQuote, 'secretary' => $secretary,
         'treasury' => $treasury, 'budget' => $budget] = $this->scenario(19000, 21000);
        $official = $this->addAlternativeQuote($req, 20000);
        $this->actingAs($secretary)
            ->post(route('urus_setia.jksh-b.record', $req), $this->payload($official, 'Approved_Alternative'))
            ->assertRedirect();
        $this->actingAs($treasury)
            ->post(route('bendahari.approvals.jksh.verify', $req))
            ->assertRedirect();

        $fresh = $req->fresh();
        $this->assertSame('Approved_JKSH', $fresh->request_status);
        $this->assertEquals($official->getKey(), $fresh->selected_quotation_id);
        $this->assertEquals(20000, (float) $fresh->approved_amount);
        $this->assertEquals(20000, (float) $fresh->budget_reservation_amount);
        $this->assertEquals(20000, (float) $budget->fresh()->reserved_amount);
        $this->assertTrue(\App\Services\HigherValueLocalOrder::eligible($fresh));

        // The original higher-value supplier-evidence access must not be
        // accidentally blocked merely because the final price is RM20,000.
        $evidencePath = 'procurement/supporting-documents/test/ssm.pdf';
        Storage::disk('local')->put($evidencePath, '%PDF-1.4 test fixture');
        $official->update(['ssm_certificate_path' => $evidencePath]);
        $this->actingAs($treasury)->get(route('procurement.supporting-document.show', [
            'vendorQuotation' => $official,
            'document' => 'ssm_certificate',
        ]))->assertOk();

        $finance = User::create([
            'ptj_id' => $req->ptj_id, 'staff_id' => 'F' . $req->getKey(),
            'user_name' => 'Finance Test', 'email' => 'f' . $req->getKey() . '@example.test',
            'role' => 'finance_officer', 'password' => 'password123', 'is_active' => true,
        ]);
        $this->actingAs($finance)
            ->get(route('finance.lo.index'))
            ->assertOk()->assertSee('REQ-' . str_pad((string)$fresh->getKey(), 4, '0', STR_PAD_LEFT));
        $this->actingAs($treasury)
            ->post(route('bendahari.approvals.jksh.verify', $req))
            ->assertStatus(409);
        $this->assertEquals(20000, (float) $budget->fresh()->reserved_amount);
    }

    public function test_approved_kj_selection_is_automatic_and_rejects_submitted_selection(): void
    {
        ['req' => $req, 'quote' => $kjQuote, 'secretary' => $secretary] = $this->scenario();
        $invalid = $this->payload($kjQuote);
        $invalid['selected_quotation_id'] = $kjQuote->getKey();
        $this->actingAs($secretary)
            ->post(route('urus_setia.jksh-b.record', $req), $invalid)
            ->assertSessionHasErrors('selected_quotation_id');
        $this->assertDatabaseMissing('jksh_b_decisions', [
            'procurement_request_id' => $req->getKey(),
        ]);

        $this->actingAs($secretary)
            ->post(route('urus_setia.jksh-b.record', $req), $this->payload($kjQuote))
            ->assertRedirect();
        $this->assertDatabaseHas('jksh_b_decisions', [
            'procurement_request_id' => $req->getKey(),
            'selected_quotation_id' => $kjQuote->getKey(),
            'committee_decision' => 'Approved',
        ]);
    }

    public function test_approved_alternative_requires_a_different_valid_quotation(): void
    {
        ['req' => $req, 'quote' => $kjQuote, 'secretary' => $secretary] = $this->scenario();

        $missing = $this->payload($kjQuote, 'Approved_Alternative');
        unset($missing['selected_quotation_id']);
        $this->actingAs($secretary)
            ->post(route('urus_setia.jksh-b.record', $req), $missing)
            ->assertSessionHasErrors('selected_quotation_id');

        // A crafted request must not use the KJ quotation in alternative mode.
        $this->actingAs($secretary)
            ->post(route('urus_setia.jksh-b.record', $req), $this->payload($kjQuote, 'Approved_Alternative'))
            ->assertStatus(422);
        $this->assertDatabaseMissing('jksh_b_decisions', [
            'procurement_request_id' => $req->getKey(),
        ]);

        $other1 = $this->addAlternativeQuote($req, 20000);
        $other2 = $this->addAlternativeQuote($req, 22000);
        $html = $this->actingAs($secretary)
            ->get(route('urus_setia.jksh-b.show', $req))
            ->assertOk()
            ->assertSee('Approved — KJ Selection')
            ->assertSee('Approved — Committee-Selected Alternative')
            ->getContent();
        $this->assertSame(1, preg_match('/<select[^>]+id="selected_quotation_id"[^>]*>.*?<\/select>/s', $html, $matches));
        $this->assertStringNotContainsString('value="' . $kjQuote->getKey() . '"', $matches[0]);
        $this->assertStringContainsString('value="' . $other1->getKey() . '"', $matches[0]);
        $this->assertStringContainsString('value="' . $other2->getKey() . '"', $matches[0]);
    }

    public function test_deferred_is_disabled_for_new_records_and_rejected_cannot_select_vendor(): void
    {
        ['req' => $req, 'quote' => $kjQuote, 'secretary' => $secretary] = $this->scenario();
        $this->actingAs($secretary)
            ->post(route('urus_setia.jksh-b.record', $req), $this->payload($kjQuote, 'Deferred'))
            ->assertSessionHasErrors('committee_decision');

        $payload = $this->payload($kjQuote, 'Rejected');
        $payload['selected_quotation_id'] = $kjQuote->getKey();
        $this->actingAs($secretary)
            ->post(route('urus_setia.jksh-b.record', $req), $payload)
            ->assertSessionHasErrors('selected_quotation_id');
    }

    public function test_other_requests_quotation_and_out_of_budget_alternative_are_rejected(): void
    {
        ['req' => $req, 'quote' => $kjQuote, 'secretary' => $secretary,
         'treasury' => $treasury, 'budget' => $budget] = $this->scenario();
        $anotherRequest = $this->scenario();
        $invalid = $this->payload($anotherRequest['quote'], 'Approved_Alternative');
        $this->actingAs($secretary)
            ->post(route('urus_setia.jksh-b.record', $req), $invalid)
            ->assertStatus(422);

        $official = $this->addAlternativeQuote($req, 24000);
        $budget->update(['allocated_amount' => 22000]);
        $this->actingAs($secretary)
            ->post(route('urus_setia.jksh-b.record', $req), $this->payload($official, 'Approved_Alternative'))
            ->assertRedirect();
        $this->actingAs($treasury)
            ->post(route('bendahari.approvals.jksh.verify', $req))
            ->assertStatus(409);
        $this->assertSame('Pending_JKSH_Verification', $req->fresh()->request_status);
        $this->assertEquals($kjQuote->getKey(), $req->fresh()->selected_quotation_id);
        $this->assertEquals(21000, (float) $budget->fresh()->reserved_amount);
    }

    public function test_lower_value_and_unauthorized_users_cannot_record_or_verify(): void
    {
        ['req' => $req, 'quote' => $quote, 'secretary' => $secretary,
         'treasury' => $treasury, 'ptj' => $ptj] = $this->scenario(20000, 20000);

        $this->actingAs($secretary)
            ->post(route('urus_setia.jksh-b.record', $req), $this->payload($quote))
            ->assertStatus(409);
        $this->actingAs($ptj)
            ->get(route('urus_setia.jksh-b.index'))
            ->assertForbidden();
        $this->actingAs($treasury)
            ->post(route('bendahari.approvals.jksh.verify', $req))
            ->assertStatus(409);
        $this->assertDatabaseMissing('jksh_b_decisions', [
            'procurement_request_id' => $req->getKey(),
        ]);
        $this->assertSame('Approved_KJ', $req->fresh()->request_status);
    }
}

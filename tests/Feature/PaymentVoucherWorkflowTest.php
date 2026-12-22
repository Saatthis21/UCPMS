<?php

namespace Tests\Feature;

use App\Models\DeliveryOrder;
use App\Models\LocalOrder;
use App\Models\ProcurementRequest;
use App\Models\PtjBudget;
use App\Models\PtjDepartment;
use App\Models\RequestItem;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorQuotation;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PaymentVoucherWorkflowTest extends TestCase
{
    private bool $started = false;

    protected function setUp(): void
    {
        parent::setUp();
        if (config('database.default') !== 'mysql'
            || config('database.connections.mysql.database') !== 'ucpms_testing') {
            $this->markTestSkipped('Use the isolated ucpms_testing MySQL database.');
        }
        if (!Schema::hasColumn('delivery_orders', 'voucher_details')
            || !Schema::hasTable('local_order_items')
            || !Schema::hasColumn('delivery_orders', 'invoice_verification_status')
            || !Schema::hasColumn('delivery_orders', 'voucher_approved_at')
            || !Schema::hasColumn('users', 'finance_permission')) {
            $this->markTestSkipped('Apply the UCPMS migrations to the isolated test database.');
        }
        DB::beginTransaction();
        $this->started = true;
        Storage::fake('local');
        Storage::fake('public');
    }

    protected function tearDown(): void
    {
        if ($this->started) DB::rollBack();
        parent::tearDown();
    }

    private function example(int $amount = 5100, bool $legacy = false): array
    {
        $suffix = bin2hex(random_bytes(4));
        $dept = PtjDepartment::create(['department_name' => 'Test ' . $suffix,
            'department_code' => 'T' . $suffix, 'is_active' => true]);
        $users = [];
        foreach (['ptj', 'kj', 'finance_officer', 'bendahari'] as $role) {
            $users[$role] = User::create(['staff_id' => $role . $suffix,
                'user_name' => 'Test ' . $role, 'email' => $role . $suffix . '@example.test',
                'role' => $role, 'finance_permission' => $role === 'finance_officer' ? 'preparer' : null, 'ptj_id' => $role !== 'bendahari' ? $dept->getKey() : null,
                'password' => 'password123', 'is_active' => true]);
        }
        $users['approver'] = User::create(['staff_id' => 'approver' . $suffix,
            'user_name' => 'Test Approver', 'email' => 'approver' . $suffix . '@example.test',
            'role' => 'finance_officer', 'finance_permission' => 'approver', 'ptj_id' => null,
            'password' => 'password123', 'is_active' => true]);
        $budget = PtjBudget::create(['ptj_id' => $dept->getKey(), 'budget_year' => now()->year,
            'allocated_amount' => 100000, 'used_amount' => $amount, 'reserved_amount' => 0]);
        $vendor = Vendor::create(['company_name' => 'Example ' . $suffix, 'ssm_number' => 'SSM' . $suffix,
            'bank_account' => 'TEST' . $suffix, 'vendor_rating' => 0]);
        $request = ProcurementRequest::create(['ptj_id' => $dept->getKey(), 'user_id' => $users['ptj']->getKey(),
            'request_title' => 'Test order', 'request_description' => 'Demonstration only',
            'estimated_amount' => $amount, 'approved_amount' => $amount, 'budget_reservation_amount' => 0,
            'request_status' => 'Completed']);
        $quote = VendorQuotation::create(['procurement_request_id' => $request->getKey(),
            'vendor_id' => $vendor->getKey(), 'quotation_reference_number' => 'Q-' . $suffix,
            'quotation_date' => now()->toDateString(), 'total_amount' => $amount, 'quotation_file_path' => 'test/quote.pdf']);
        $request->update(['selected_quotation_id' => $quote->getKey()]);
        $lo = LocalOrder::create(['procurement_request_id' => $request->getKey(), 'selected_quotation_id' => $quote->getKey(),
            'lo_number' => 'LO-TEST-' . $suffix, 'lo_date' => now()->toDateString(), 'total_amount' => $amount,
            'lo_file_path' => 'local_orders/lower_value/' . $suffix . '.approved.pdf', 'lo_status' => 'Delivered']);
        $item = RequestItem::create(['procurement_request_id' => $request->getKey(), 'item_name' => 'Equipment',
            'item_description' => 'Approved item', 'quantity' => 2, 'unit_price' => $amount / 2, 'total_price' => $amount]);
        if (!$legacy) {
            $lo->items()->create(['request_item_id' => $item->getKey(), 'item_name' => 'Equipment',
                'item_description' => 'Approved item', 'quantity' => 2, 'unit_price' => $amount / 2, 'line_total' => $amount]);
        }
        $delivery = DeliveryOrder::create(['local_order_id' => $lo->getKey(), 'user_id' => $users['ptj']->getKey(),
            'do_number' => 'DO-' . $suffix, 'do_pdf_path' => ($legacy ? 'test/' : 'private_delivery_orders/do/') . $suffix . '-do.pdf',
            'invoice_pdf_path' => ($legacy ? 'test/' : 'private_delivery_orders/invoices/') . $suffix . '-invoice.pdf', 'payment_status' => 'Pending', 'invoice_verification_status' => 'Pending',
            'delivery_date' => now()->toDateString(), 'vendor_rating' => 4, 'delivery_order_status' => 'Matched']);
        if (!$legacy) $delivery->update(['invoice_reference' => 'INV-ORIGINAL', 'ir_number' => 'IR-TEST-' . $suffix]);
        Storage::disk('local')->put($lo->lo_file_path, '%PDF-1.4 Test LO');
        Storage::disk($legacy ? 'public' : 'local')->put($delivery->do_pdf_path, '%PDF-1.4 Test DO');
        Storage::disk($legacy ? 'public' : 'local')->put($delivery->invoice_pdf_path, '%PDF-1.4 Test invoice');
        return compact('users', 'budget', 'request', 'lo', 'delivery');
    }

    private function exercise(int $amount, bool $legacy = false): void
    {
        extract($this->example($amount, $legacy));
        $url = fn ($name) => route('bendahari.payments.' . $name, $delivery);
        $fo = fn ($name) => route('finance.vouchers.' . $name, $delivery);
        $kj = fn ($name) => route('kj.invoices.' . $name, $delivery);
        $ptj = fn ($name) => route('ptj.invoices.' . $name, $delivery);
        $this->actingAs($users['finance_officer'])->get($fo('show'))->assertForbidden();
        $this->post($fo('voucher.generate'), ['invoice_reference' => 'INV-TEST'])->assertForbidden();
        $this->actingAs($users['bendahari'])->get($url('show'))->assertForbidden();
        $this->get(route('bendahari.payments.index'))->assertOk()->assertDontSee($lo->lo_number);
        $this->post($url('mark-paid'))->assertSessionHasErrors('payment');

        $other = $this->example();
        $this->actingAs($other['users']['kj'])->get($kj('invoice'))->assertForbidden();
        $this->actingAs($other['users']['ptj'])->get($ptj('show'))->assertForbidden();
        $this->actingAs($users['kj'])->get($kj('show'))->assertOk()
            ->assertSee($legacy ? 'Invoice number or IR is missing' : 'Verify Invoice');
        $this->get($kj('invoice'))->assertOk();
        $originalIr = $delivery->ir_number;
        $revision = hash('sha256', $delivery->invoice_pdf_path);
        $this->from($kj('show'))->post($kj('decision'), ['decision' => 'return', 'invoice_revision' => $revision])
            ->assertSessionHasErrors('reason');
        $this->post($kj('decision'), ['decision' => 'return', 'reason' => 'Incorrect invoice',
            'invoice_revision' => $revision])->assertRedirect($kj('show'));
        $this->assertSame('Returned', $delivery->fresh()->invoice_verification_status);
        $this->actingAs($users['ptj'])->get($ptj('show'))->assertOk()->assertSee('Incorrect invoice');
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadHTML('<p>Corrected test invoice</p>')->output();
        $this->from($ptj('show'))->post($ptj('resubmit'), ['invoice_pdf' => UploadedFile::fake()->createWithContent('invoice.pdf', $pdf)])
            ->assertSessionHasErrors('invoice_reference');
        $this->from($ptj('show'))->post($ptj('resubmit'), ['invoice_reference' => 'INV-CORRECTED', 'invoice_pdf' => UploadedFile::fake()->createWithContent('invoice.pdf', $pdf)])
            ->assertRedirect($ptj('show'));
        $delivery->refresh();
        $this->assertSame('Pending', $delivery->invoice_verification_status);
        $this->assertSame('INV-CORRECTED', $delivery->invoice_reference);
        $this->assertNotNull($delivery->ir_number);
        if ($originalIr) $this->assertSame($originalIr, $delivery->ir_number);
        Storage::disk('local')->assertExists($delivery->invoice_pdf_path);
        $this->actingAs($users['kj'])->from($kj('show'))->post($kj('decision'), ['decision' => 'verify', 'invoice_revision' => $revision])
            ->assertSessionHasErrors('payment');
        $this->post($kj('decision'), ['decision' => 'verify', 'invoice_revision' => hash('sha256', $delivery->invoice_pdf_path)])
            ->assertRedirect($kj('show'));
        $this->assertSame('Verified', $delivery->fresh()->invoice_verification_status);
        $this->actingAs($other['users']['finance_officer'])->get($fo('show'))->assertForbidden();
        $this->post($fo('voucher.generate'), ['invoice_reference' => 'INV-TEST'])->assertForbidden();
        $this->actingAs($users['finance_officer'])->get($fo('show'))->assertOk()->assertSee('Prepare &amp; Submit Voucher', false);
        // Voucher generation must reject manual replacement of the registered supplier reference.
        $this->from($fo('show'))
            ->post($fo('voucher.generate'), ['invoice_reference' => 'MANUAL'])
            ->assertSessionHasErrors('invoice_reference');

        $this->assertNull($delivery->fresh()->voucher_details);
        $this->assertNull($delivery->fresh()->voucher_file_path);
        $this->from($fo('show'))->post($fo('voucher.generate'), [])->assertRedirect($fo('show'));
        $delivery->refresh();
        $this->assertSame($delivery->ir_number, $delivery->voucher_details['ir_number']);
        $this->assertSame('INV-CORRECTED', $delivery->voucher_details['invoice_reference']);
        $this->assertNull($delivery->voucher_approved_at);
        $this->assertSame($amount * 100, $delivery->voucher_details['amount_cents']);
        $this->assertSame($lo->selectedQuotation->vendor->ssm_number, $delivery->voucher_details['vendor_ssm']);
        $this->assertSame('REQ-' . str_pad((string) $request->getKey(), 4, '0', STR_PAD_LEFT),
            $delivery->voucher_details['request_reference']);

        // Verify the Blade source actually displays the extra metadata and unit price.
        $items = \App\Services\LocalOrderDocument::storedItems($lo);
        if ($legacy) {
            $items = [['item_name' => $request->request_title, 'quantity' => null, 'line_total' => $amount]];
        }
        $rendered = view('execution.paymentVoucherPdf', ['voucher' => $delivery->voucher_details, 'items' => $items])->render();
        $this->assertStringContainsString('Supplier SSM No.', $rendered);
        $this->assertStringContainsString($delivery->voucher_details['vendor_ssm'], $rendered);
        $this->assertStringContainsString($delivery->voucher_details['request_reference'], $rendered);
        $this->assertStringContainsString('Unit Price (RM)', $rendered);
        if (!$legacy) {
            $this->assertStringContainsString(number_format($amount / 2, 2), $rendered);
        } else {
            $this->assertStringContainsString('Historical LO:', $rendered);
        }
        $number = $delivery->voucher_details['number'];
        $path = $delivery->voucher_file_path;
        $this->assertNotNull($path);
        Storage::disk('local')->assertExists($path);
        $this->assertStringStartsWith('%PDF-', Storage::disk('local')->get($path));
        $this->get($fo('show'))->assertOk()->assertSee($number)->assertSee('Awaiting voucher approval')
            ->assertDontSee('Confirm Voucher');
        $this->get($fo('voucher.view'))->assertOk();
        $this->assertSame('finance_direct', $delivery->voucher_details['generation_mode']);
        // Neither another preparer nor the original preparer can approve.
        $rev = hash('sha256', $path);
        $this->post($fo('voucher.generate'), [])->assertSessionHasErrors('payment');
        $this->post($fo('voucher.approve'), ['voucher_revision' => $rev])->assertForbidden();
        $this->actingAs($other['users']['finance_officer'])->post($fo('voucher.approve'), ['voucher_revision' => $rev])->assertForbidden();
        $this->actingAs($users['bendahari'])->get(route('bendahari.payments.index'))->assertOk()->assertDontSee($lo->lo_number);
        $this->get($url('show'))->assertForbidden();
        $this->post($url('mark-paid'), ['voucher_revision' => $rev])->assertSessionHasErrors('payment');
        $file = UploadedFile::fake()->createWithContent('demonstration-evidence.pdf', $pdf);
        $this->post($url('evidence.upload'), ['payment_evidence' => $file, 'voucher_revision' => $rev])->assertSessionHasErrors('payment');
        $users['finance_officer']->update(['finance_permission' => 'approver', 'ptj_id' => null]);
        $this->actingAs($users['finance_officer']->fresh())->post($fo('voucher.approve'), ['voucher_revision' => $rev])->assertForbidden();
        $users['finance_officer']->update(['finance_permission' => 'preparer', 'ptj_id' => $request->ptj_id]);

        $users['finance_officer']->update(['finance_permission' => null]);
        $this->actingAs($users['finance_officer']->fresh())->get(route('finance.vouchers.index'))->assertForbidden();
        $this->get($fo('show'))->assertForbidden();
        $users['finance_officer']->update(['finance_permission' => 'preparer']);
        $this->actingAs($users['approver'])->get(route('finance.vouchers.index'))->assertOk()->assertSee($delivery->ir_number);
        $this->get($fo('show'))->assertOk()->assertSee('Approve Payment Voucher');
        $this->post($fo('voucher.generate'), [])->assertForbidden();
        $this->from($fo('show'))->post($fo('voucher.approve'), ['voucher_revision' => $rev])->assertRedirect($fo('show'));
        $delivery->refresh();
        $this->assertTrue($delivery->hasApprovedVoucher());
        $this->assertSame($users['approver']->getKey(), (int) $delivery->voucher_approved_by);
        $this->assertNotNull($delivery->voucher_approved_at);
        Storage::disk('local')->assertMissing($path);
        $path = $delivery->voucher_file_path;
        $rendered = view('execution.paymentVoucherPdf', ['voucher' => $delivery->voucher_details, 'items' => $items])->render();
        $this->assertStringContainsString('Approved by:', $rendered);
        $this->assertStringContainsString($users['approver']->user_name, $rendered);
        $this->actingAs($users['bendahari'])->get(route('bendahari.payments.index'))->assertOk()->assertSee($lo->lo_number);
        $this->get($url('show'))->assertOk()->assertSee($number);
        $this->post($url('mark-paid'), ['voucher_revision' => hash('sha256', $path)])->assertSessionHasErrors('payment');

        $file = UploadedFile::fake()->createWithContent('demonstration-evidence.pdf', $pdf);
        $this->from($url('show'))->post($url('evidence.upload'), ['payment_evidence' => $file, 'voucher_revision' => hash('sha256', $path)])->assertRedirect($url('show'));
        $delivery->refresh();
        $oldEvidence = $delivery->payment_evidence_path;
        Storage::disk('local')->assertExists($oldEvidence);
        $this->get($url('evidence.view'))->assertOk();

        // Regeneration invalidates approval and evidence even when references are unchanged.
        $oldPath = $path;
        $revision = hash('sha256', $oldPath);
        $this->actingAs($users['finance_officer']->fresh())->from($fo('show'))->post($fo('voucher.generate'), [
            'voucher_revision' => $revision,
        ])->assertRedirect($fo('show'));
        $delivery->refresh();
        $path = $delivery->voucher_file_path;
        $this->assertNotSame($oldPath, $path);
        $this->assertSame($number, $delivery->voucher_details['number']);
        $this->assertSame('INV-CORRECTED', $delivery->voucher_details['invoice_reference']);
        $this->assertNull($delivery->voucher_approved_by);
        $this->assertNull($delivery->voucher_approved_at);
        $this->assertNull($delivery->payment_evidence_path);
        Storage::disk('local')->assertMissing($oldPath);
        Storage::disk('local')->assertMissing($oldEvidence);
        $this->actingAs($users['bendahari'])->get($url('show'))->assertForbidden();
        $this->post($url('mark-paid'), ['voucher_revision' => hash('sha256', $path)])->assertSessionHasErrors('payment');

        $this->actingAs($users['approver'])->from($fo('show'))->post($fo('voucher.approve'), ['voucher_revision' => $revision])->assertSessionHasErrors('payment');
        $this->post($fo('voucher.approve'), ['voucher_revision' => hash('sha256', $path)])->assertRedirect($fo('show'));
        $delivery->refresh();
        $path = $delivery->voucher_file_path;
        $this->assertTrue($delivery->hasApprovedVoucher());
        // Correcting an invoice after approval also invalidates the voucher.
        $ir = $delivery->ir_number;
        $this->actingAs($users['kj'])->from($kj('show'))->post($kj('decision'), [
            'decision' => 'return', 'reason' => 'Supplier invoice number needs correction',
            'invoice_revision' => hash('sha256', $delivery->invoice_pdf_path),
        ])->assertRedirect($kj('show'));
        $delivery->refresh();
        $this->assertNull($delivery->voucher_approved_at);
        $this->assertNull($delivery->voucher_file_path);
        $this->assertSame($ir, $delivery->ir_number);
        Storage::disk('local')->assertMissing($path);
        $this->actingAs($users['ptj'])->from($ptj('show'))->post($ptj('resubmit'), [
            'invoice_reference' => 'INV-FINAL', 'invoice_pdf' => UploadedFile::fake()->createWithContent('invoice.pdf', $pdf),
        ])->assertRedirect($ptj('show'));
        $delivery->refresh();
        $this->assertSame($ir, $delivery->ir_number);
        $this->actingAs($users['kj'])->from($kj('show'))->post($kj('decision'), [
            'decision' => 'verify', 'invoice_revision' => hash('sha256', $delivery->invoice_pdf_path),
        ])->assertRedirect($kj('show'));
        $this->actingAs($users['finance_officer']->fresh())->from($fo('show'))->post($fo('voucher.generate'), [])
            ->assertRedirect($fo('show'));
        $delivery->refresh();
        $this->assertSame($number, $delivery->voucher_details['number']);
        $this->assertSame('INV-FINAL', $delivery->voucher_details['invoice_reference']);
        $this->actingAs($users['approver'])->from($fo('show'))->post($fo('voucher.approve'), [
            'voucher_revision' => hash('sha256', $delivery->voucher_file_path),
        ])->assertRedirect($fo('show'));
        $delivery->refresh();
        $path = $delivery->voucher_file_path;
        $this->assertTrue($delivery->hasApprovedVoucher());
        $this->actingAs($users['bendahari'])->get($url('show'))->assertOk();

        $replacement = UploadedFile::fake()->createWithContent('demonstration-evidence.pdf', Storage::disk('local')->get($path));
        $this->from($url('show'))->post($url('evidence.upload'), ['payment_evidence' => $replacement, 'voucher_revision' => hash('sha256', $path)])->assertRedirect($url('show'));
        $delivery->refresh();
        Storage::disk('local')->assertExists($delivery->payment_evidence_path);

        $this->post($url('mark-paid'), ['voucher_revision' => hash('sha256', $path)])->assertRedirect(route('bendahari.payments.history'));
        $delivery->refresh();
        $this->assertSame('Paid', $delivery->payment_status);
        $this->assertNotNull($delivery->paid_at);
        $this->assertSame($path, $delivery->voucher_file_path);
        $this->assertEquals($amount, $budget->fresh()->used_amount);
        $this->assertEquals(0, $budget->fresh()->reserved_amount);
        $this->assertSame('Completed', $request->fresh()->request_status);
        $this->assertSame('Delivered', $lo->fresh()->lo_status);
        $this->get(route('bendahari.payments.history', ['search' => $number]))->assertOk()->assertSee($number);
        $this->get($url('show'))->assertOk()->assertSee('View Payment Evidence')->assertSee('View Voucher')->assertDontSee('Correct Invoice Reference');
        $this->post($url('mark-paid'))->assertSessionHasErrors('payment');
        $this->actingAs($users['finance_officer'])->post($fo('voucher.generate'), ['voucher_revision' => hash('sha256', $path)])->assertSessionHasErrors('payment');
        $this->actingAs($users['ptj'])->get($ptj('show'))->assertOk()->assertSee($delivery->paid_at->format('d M Y, h:i A'));
        $this->get($url('voucher.view'))->assertForbidden();
        $this->get($url('evidence.view'))->assertForbidden();
    }

    public function test_lower_value_payment(): void { $this->exercise(5100); }

    public function test_higher_value_payment(): void { $this->exercise(21000); }

    public function test_higher_value_historical_lo_payment(): void { $this->exercise(21000, true); }

    public function test_central_approver_can_review_prepared_vouchers_across_ptjs(): void
    {
        $first = $this->example();
        $second = $this->example(21000);
        $approver = $first['users']['approver'];

        $this->actingAs($approver)->get(route('finance_officer.dashboard'))
            ->assertOk()->assertSee('All PTJs')->assertSee('Approve Vouchers')
            ->assertDontSee('Local Order Preparation');

        foreach ([$first, $second] as $example) {
            $delivery = $example['delivery'];
            $url = fn ($name) => route('finance.vouchers.' . $name, $delivery);
            $delivery->update([
                'invoice_verification_status' => 'Verified',
                'invoice_verified_by' => $example['users']['kj']->getKey(),
                'invoice_verified_at' => now(),
            ]);
            // Central approval access starts after voucher submission.
            $this->actingAs($approver)->get($url('show'))->assertForbidden();
            $this->get($url('invoice'))->assertForbidden();
            $this->post($url('voucher.generate'), [])->assertForbidden();

            $this->actingAs($example['users']['finance_officer'])
                ->from($url('show'))
                ->post($url('voucher.generate'), [])
                ->assertSessionHasNoErrors()
                ->assertRedirect($url('show'));
            $delivery->refresh();
            $revision = hash('sha256', $delivery->voucher_file_path);

            $this->actingAs($approver)
                ->get(route('finance.vouchers.index', ['search' => $delivery->ir_number]))
                ->assertOk()->assertSee($delivery->ir_number)
                ->assertSee($example['request']->ptjDepartment->department_name);
            $this->get($url('show'))->assertOk()->assertSee('Approve Payment Voucher')
                ->assertDontSee('Regenerate &amp; Submit', false);
            foreach (['invoice', 'local-order', 'delivery-order', 'voucher.view'] as $document) {
                $this->get($url($document))->assertOk();
            }
            $this->post($url('voucher.generate'), [])->assertForbidden();
            $this->post(route('bendahari.payments.mark-paid', $delivery), [
                'voucher_revision' => $revision,
            ])->assertForbidden();
            $this->from($url('show'))->post($url('voucher.approve'), [
                'voucher_revision' => $revision,
            ])->assertRedirect($url('show'));
            $this->assertEquals($approver->getKey(), $delivery->fresh()->voucher_approved_by);
            $this->assertTrue($delivery->fresh()->hasApprovedVoucher());
        }

        // Preparer remains department-scoped even after central approval.
        $this->actingAs($first['users']['finance_officer'])
            ->get(route('finance.vouchers.show', $second['delivery']))->assertForbidden();
    }

    public function test_already_paid_legacy_record_is_read_only(): void
    {
        extract($this->example());
        $delivery->update(['payment_status' => 'Paid']);
        $this->actingAs($users['bendahari'])->get(route('bendahari.payments.show', $delivery))
            ->assertOk()->assertSee('No voucher is available.');
        $this->actingAs($users['finance_officer'])->post(route('finance.vouchers.voucher.generate', $delivery), ['invoice_reference' => 'TEST'])
            ->assertForbidden();
        $this->assertNull($delivery->fresh()->voucher_details);
    }
}

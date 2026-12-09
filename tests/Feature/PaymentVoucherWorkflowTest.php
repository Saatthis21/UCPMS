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
            || !str_ends_with((string) config('database.connections.mysql.database'), '_test')) {
            $this->markTestSkipped('Use an isolated MySQL database ending in _test.');
        }
        if (!Schema::hasColumn('delivery_orders', 'voucher_details')
            || !Schema::hasTable('local_order_items')) {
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
        foreach (['ptj', 'bendahari'] as $role) {
            $users[$role] = User::create(['staff_id' => $role . $suffix,
                'user_name' => 'Test ' . $role, 'email' => $role . $suffix . '@example.test',
                'role' => $role, 'ptj_id' => $role === 'ptj' ? $dept->getKey() : null,
                'password' => 'password123', 'is_active' => true]);
        }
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
            'do_number' => 'DO-' . $suffix, 'do_pdf_path' => 'test/' . $suffix . '-do.pdf',
            'invoice_pdf_path' => 'test/' . $suffix . '-invoice.pdf', 'payment_status' => 'Pending',
            'delivery_date' => now()->toDateString(), 'vendor_rating' => 4, 'delivery_order_status' => 'Matched']);
        Storage::disk('local')->put($lo->lo_file_path, '%PDF-1.4 Test LO');
        Storage::disk('public')->put($delivery->do_pdf_path, '%PDF-1.4 Test DO');
        Storage::disk('public')->put($delivery->invoice_pdf_path, '%PDF-1.4 Test invoice');
        return compact('users', 'budget', 'request', 'lo', 'delivery');
    }

    private function exercise(int $amount, bool $legacy = false): void
    {
        extract($this->example($amount, $legacy));
        $url = fn ($name) => route('bendahari.payments.' . $name, $delivery);
        $this->actingAs($users['ptj'])->post($url('voucher.generate'), ['invoice_reference' => 'INV-TEST'])->assertForbidden();
        $this->actingAs($users['bendahari'])->get($url('show'))->assertOk()->assertSee('Generate Payment Voucher');
        $this->from($url('show'))->post($url('mark-paid'))->assertSessionHasErrors('payment');
        $this->post($url('evidence.upload'), ['payment_evidence' => UploadedFile::fake()->create('not-pdf.txt', 1)])
            ->assertSessionHasErrors('payment_evidence');

        Storage::disk('public')->delete($delivery->invoice_pdf_path);
        $this->post($url('voucher.generate'), ['invoice_reference' => 'INV-TEST'])->assertSessionHasErrors('payment');
        Storage::disk('public')->put($delivery->invoice_pdf_path, '%PDF-1.4 Test invoice');
        $this->post($url('voucher.generate'), ['invoice_reference' => 'INV-TEST'])->assertRedirect($url('show'));
        $delivery->refresh();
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
        $this->get($url('show'))->assertOk()->assertSee($number)->assertSee('Correct Invoice Reference')
            ->assertDontSee('Confirm Voucher');
        $this->get($url('voucher.view'))->assertOk();
        // Duplicate generation without an explicit current-voucher revision is rejected.
        $this->post($url('voucher.generate'), ['invoice_reference' => 'INV-TEST'])->assertSessionHasErrors('payment');
        $this->post($url('mark-paid'))->assertSessionHasErrors('payment');
        $this->assertSame('Pending', $delivery->fresh()->payment_status);

        // The generated PDF itself is merely a valid PDF fixture for upload validation.
        $file = UploadedFile::fake()->createWithContent('demonstration-evidence.pdf', Storage::disk('local')->get($path));
        $this->post($url('evidence.upload'), ['payment_evidence' => $file])->assertRedirect($url('show'));
        $delivery->refresh();
        Storage::disk('local')->assertExists($delivery->payment_evidence_path);
        $this->get($url('evidence.view'))->assertOk();
        // Correction reuses the number and clears evidence tied to the old PDF.
        $oldEvidence = $delivery->payment_evidence_path;
        $oldPath = $path;
        $revision = hash('sha256', $oldPath);
        $this->post($url('voucher.generate'), [
            'invoice_reference' => 'INV-CORRECTED', 'voucher_revision' => $revision,
        ])->assertRedirect($url('show'));
        $delivery->refresh();
        $path = $delivery->voucher_file_path;
        $this->assertNotSame($oldPath, $path);
        $this->assertSame($number, $delivery->voucher_details['number']);
        $this->assertSame('INV-CORRECTED', $delivery->voucher_details['invoice_reference']);
        $this->assertNull($delivery->payment_evidence_path);
        Storage::disk('local')->assertMissing($oldPath);
        Storage::disk('local')->assertMissing($oldEvidence);
        Storage::disk('local')->assertExists($path);
        $this->get($url('show'))->assertOk()->assertSee('INV-CORRECTED');
        $this->post($url('voucher.generate'), [
            'invoice_reference' => 'INV-STALE', 'voucher_revision' => $revision,
        ])->assertSessionHasErrors('payment');
        $this->post($url('mark-paid'))->assertSessionHasErrors('payment');

        $replacement = UploadedFile::fake()->createWithContent('demonstration-evidence.pdf', Storage::disk('local')->get($path));
        $this->post($url('evidence.upload'), ['payment_evidence' => $replacement])->assertRedirect($url('show'));
        $delivery->refresh();
        Storage::disk('local')->assertExists($delivery->payment_evidence_path);

        $this->post($url('mark-paid'))->assertRedirect(route('bendahari.payments.history'));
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
        $this->post($url('voucher.generate'), ['invoice_reference' => 'INV-CHANGED', 'voucher_revision' => hash('sha256', $path)])->assertSessionHasErrors('payment');
        $this->actingAs($users['ptj'])->get($url('voucher.view'))->assertForbidden();
        $this->get($url('evidence.view'))->assertForbidden();
    }

    public function test_lower_value_payment(): void { $this->exercise(5100); }

    public function test_higher_value_historical_lo_payment(): void { $this->exercise(21000, true); }

    public function test_already_paid_legacy_record_is_read_only(): void
    {
        extract($this->example());
        $delivery->update(['payment_status' => 'Paid']);
        $this->actingAs($users['bendahari'])->get(route('bendahari.payments.show', $delivery))
            ->assertOk()->assertSee('No voucher is available.');
        $this->post(route('bendahari.payments.voucher.generate', $delivery), ['invoice_reference' => 'TEST'])
            ->assertSessionHasErrors('payment');
        $this->assertNull($delivery->fresh()->voucher_details);
    }
}

<?php

namespace Tests\Feature;

use App\Models\JkshBDecision;
use App\Models\LocalOrder;
use App\Models\ProcurementRequest;
use App\Models\PtjBudget;
use App\Models\PtjDepartment;
use App\Models\RequestItem;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorQuotation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** MySQL integration tests: isolated ucpms_testing database only. */
class LocalOrderDocumentWorkflowTest extends TestCase
{
    private bool $transactionStarted = false;

    protected function setUp(): void
    {
        parent::setUp();
        if (config('database.default') !== 'mysql'
            || config('database.connections.mysql.database') !== 'ucpms_testing') {
            $this->markTestSkipped('Use the isolated ucpms_testing MySQL database.');
        }
        if (!Schema::hasTable('local_order_items') || !Schema::hasColumn('users', 'signature_path') || !Schema::hasColumn('delivery_orders', 'ir_number') || !Schema::hasColumn('users', 'finance_permission')) {
            $this->markTestSkipped('Apply Phase 1 and the electronic-signature migration to the isolated test database first.');
        }
        DB::beginTransaction();
        $this->transactionStarted = true;
        Storage::fake('local');
        Storage::fake('public');

    }

    protected function tearDown(): void
    {
        if ($this->transactionStarted) {
            DB::rollBack();
        }
        parent::tearDown();
    }

    private function scenario(bool $higher): array
    {
        $suffix = bin2hex(random_bytes(4));
        $dept = PtjDepartment::create([
            'department_name' => 'Test Department ' . $suffix,
            'department_code' => 'T' . $suffix,
            'is_active' => true,
        ]);
        $users = [];
        foreach (['ptj', 'kj', 'finance_officer', 'bendahari', 'urus_setia'] as $role) {
            $users[$role] = User::create([
                'staff_id' => $role . $suffix,
                'user_name' => 'Test ' . $role,
                'email' => $role . $suffix . '@example.test',
                'role' => $role,
                'ptj_id' => in_array($role, ['ptj', 'kj', 'finance_officer'], true) ? $dept->getKey() : null,
                'password' => 'password123',
                'is_active' => true,
            ]);
        }
        $amount = $higher ? 22000 : 15000;
        $budget = PtjBudget::create([
            'ptj_id' => $dept->getKey(), 'budget_year' => now()->year,
            'allocated_amount' => 100000, 'used_amount' => 0, 'reserved_amount' => $amount,
        ]);
        $vendor = Vendor::create([
            'company_name' => 'Example Supplier ' . $suffix,
            'ssm_number' => 'SSM' . $suffix, 'bank_account' => 'TEST' . $suffix,
            'vendor_rating' => 0, 'vendor_code' => 'TEST-' . $suffix,
            'vendor_address' => 'Example Test Address',
        ]);
        $request = ProcurementRequest::create([
            'ptj_id' => $dept->getKey(), 'user_id' => $users['ptj']->getKey(),
            'request_title' => 'Test order', 'request_description' => 'Test order only',
            'estimated_amount' => $amount, 'approved_amount' => $amount,
            'budget_reservation_amount' => $amount,
            'request_status' => $higher ? 'Approved_JKSH' : 'Approved_KJ',
        ]);
        $quote = VendorQuotation::create([
            'procurement_request_id' => $request->getKey(),
            'vendor_id' => $vendor->getKey(),
            'quotation_reference_number' => 'TEST-Q-' . $suffix,
            'quotation_date' => now()->toDateString(),
            'total_amount' => $amount, 'quotation_file_path' => 'test/quotation.pdf',
        ]);
        $request->update(['selected_quotation_id' => $quote->getKey()]);
        $item = RequestItem::create([
            'procurement_request_id' => $request->getKey(),
            'item_name' => 'Equipment', 'item_description' => 'Approved equipment',
            'quantity' => 2, 'unit_price' => 100, 'total_price' => 200,
        ]);
        if ($higher) {
            Storage::disk('local')->put('test/decision.pdf', '%PDF-1.4 Test evidence only');
            JkshBDecision::create([
                'procurement_request_id' => $request->getKey(),
                'recorded_by_user_id' => $users['urus_setia']->getKey(),
                'selected_quotation_id' => $quote->getKey(),
                'decision_reference' => 'TEST-D-' . $suffix, 'decision_date' => now()->toDateString(),
                'committee_decision' => 'Approved', 'decision_remarks' => 'Test',
                'supporting_pdf_path' => 'test/decision.pdf',
                'verification_status' => 'Verified', 'verified_by_user_id' => $users['bendahari']->getKey(),
                'verified_at' => now(),
            ]);
        }
        return compact('users', 'budget', 'vendor', 'request', 'quote', 'item', 'amount');
    }

    private function exercise(bool $higher): void
    {
        $data = $this->scenario($higher);
        extract($data);
        $payload = [
            'required_delivery_date' => now()->addDays(10)->toDateString(),
            'unit_prices' => [$item->getKey() => $amount / 2],
        ];
        $route = route('finance.lo.generate', $request);
        $this->actingAs($users['finance_officer'])->post($route,
            array_replace($payload, ['required_delivery_date' => now()->subDay()->toDateString()]))
            ->assertSessionHasErrors('required_delivery_date');
        $this->assertDatabaseMissing('local_orders', ['procurement_request_id' => $request->getKey()]);

        $this->actingAs($users['finance_officer'])->post($route,
            array_replace($payload, ['unit_prices' => [$item->getKey() => 1]]))
            ->assertSessionHasErrors('lo_total');
        $this->assertDatabaseMissing('local_orders', ['procurement_request_id' => $request->getKey()]);

        $this->actingAs($users['finance_officer'])->post($route, $payload)
            ->assertRedirect(route('finance.lo.index', ['tab' => 'prepared']));
        $lo = LocalOrder::where('procurement_request_id', $request->getKey())->firstOrFail();
        $draftPath = $lo->lo_file_path;
        $this->assertSame('Draft', $lo->lo_status);
        $this->assertNull($lo->document_details['signature_profile']);
        $this->assertSame($users['finance_officer']->getKey(), $lo->document_details['prepared_by_user_id']);
        $this->actingAs($users['finance_officer'])->get(route('finance.lo.index', ['tab' => 'prepared']))
            ->assertOk()->assertSee($lo->lo_number);
        $this->actingAs($users['finance_officer'])->get(route('finance.lo.pdf', $lo))->assertOk();
        $this->assertSame($payload['required_delivery_date'], $lo->required_delivery_date->toDateString());
        $this->assertSame($vendor->vendor_code, $lo->document_details['vendor_code']);
        $this->assertSame($vendor->vendor_address, $lo->document_details['vendor_address']);
        $this->assertSame((float) ($amount / 2), (float) $lo->items()->firstOrFail()->unit_price);
        $this->assertSame((float) $amount, (float) $lo->items()->firstOrFail()->line_total);
        $this->assertStringEndsWith('.draft.pdf', $draftPath);
        Storage::disk('local')->assertExists($draftPath);
        $this->assertStringStartsWith('%PDF-', Storage::disk('local')->get($draftPath));
        $this->assertEquals($amount, $budget->fresh()->reserved_amount);
        $this->actingAs($users['ptj'])->get(route('ptj.orders.local-order', $lo))->assertForbidden();

        // Later master data changes may not rewrite a prepared order.
        $vendor->update(['vendor_address' => 'New address']);
        $this->assertSame('Example Test Address', $lo->fresh()->document_details['vendor_address']);
        $approvalRoute = $higher ? 'bendahari.lo.approve' : 'kj.lo.approve';
        $wrongRole = $higher ? 'kj' : 'bendahari';
        $rightRole = $higher ? 'bendahari' : 'kj';
        $this->actingAs($users[$wrongRole])->post(route($approvalRoute, $lo))->assertForbidden();
        $approver = $users[$rightRole];
        $reviewRoute = $higher ? 'bendahari.lo.show' : 'kj.lo.show';
        $confirmation = ['confirm_signature' => '1', 'signature_token' => str_repeat('a', 64),
            'current_password' => 'password123'];
        $this->actingAs($approver)->from(route($reviewRoute, $lo))
            ->post(route($approvalRoute, $lo), $confirmation)->assertSessionHasErrors('signature_token');
        $this->assertSame('Draft', $lo->fresh()->lo_status);
        $this->assertEquals($amount, $budget->fresh()->reserved_amount);

        // Register through the real profile route; only the owner can preview it.
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAKAAAAA3CAYAAACLrEHWAAACKElEQVR4nO2bQZLCIBBFzZSXcO81PL3XcO8xMqvMpFJogHTzG/LezilDUN580oDTPM8XABU/6g7AuUFAkIKAIAUBQQoCghQEBCkICFIQEKQgIEi5WjZ2uz/+tlXer+dk2TaMCQkIUswEXKdf6jVAChIQpJgIqEq75b6kbb90m4Bb+ZCwT8wFXFe/XlIg2zgcFrD10ss3+RCzP7qdgmEMDgn4Kf28puFtW+/Xc9qmbtQUjNovNaY7IZ6UDODt/pij7MSs+536B2rfo1h0IWBKvm3iRkuYnP7sfa4zMNX+Km6v+LAqTkoGKULCHOlvitGFdEvAdSrVTok9JURNX3OeX3v6DmqoSsDcdDuSgrVffOsU9BZk9JQM+QxoOaheBUmrZBo9JV0TsPS9qWtKrrO6vqRt6/Zr6DkliwUsFerI+3Ov8WznU3sWbXqRuyIQof+hpuBoSymXS1/iLeytSnz6m+JzFSXg0ek0t2ApvUdumyXt9SheCVFS0j0Bc5ZjWg12TkEyungLuePgjXwK9hzwkh2Ss4j3DcW+evYUbLWmt3dQocWSiaIPkKbJcazUgKsH/nZ/zDmna8CXLAFbHDr1HPi9qQXxdEieASOU/8r7wj+nORG9Pb6FfDHYLUIsp1/1cx/EQ5qAyAdfE9Cr+Ih0ZB60SBIQ+WCh+kg+gAWnqYIhJggIUhAQpCAgSEFAkIKAIAUBQQoCghQEBCkICFIQEKQgIEhBQJDyC1+slLczdIgdAAAAAElFTkSuQmCC');
        $registration = [
            'signature_mode' => 'draw', 'drawn_signature' => 'data:image/png;base64,' . base64_encode($png),
            'current_password' => 'password123',
        ];
        $this->actingAs($users['finance_officer'])->post(route('profile.signature.store'), $registration)->assertForbidden();
        $this->actingAs($approver)->post(route('profile.signature.store'), $registration)
            ->assertRedirect(route('profile.show'));
        $approver->refresh();
        $oldSignaturePath = $approver->signature_path;
        Storage::disk('local')->assertExists($oldSignaturePath);
        $this->get(route('profile.signature.show'))->assertOk();
        $this->get(route($reviewRoute, $lo))->assertOk()->assertSee('Approve &amp; Sign Local Order', false);
        $confirmation['signature_token'] = \App\Services\LocalOrderSignature::token($approver, $lo->fresh());
        $this->assertNotNull($confirmation['signature_token']);

        // Replacement invalidates a previously reviewed signature confirmation.
        $this->post(route('profile.signature.store'), $registration)->assertRedirect(route('profile.show'));
        $approver->refresh();
        Storage::disk('local')->assertMissing($oldSignaturePath);
        $this->from(route($reviewRoute, $lo))->post(route($approvalRoute, $lo), $confirmation)
            ->assertSessionHasErrors('signature_token');
        $confirmation['signature_token'] = \App\Services\LocalOrderSignature::token($approver, $lo->fresh());
        $this->from(route($reviewRoute, $lo))->post(route($approvalRoute, $lo),
            array_replace($confirmation, ['current_password' => 'incorrect']))->assertSessionHasErrors('current_password');
        $this->from(route($reviewRoute, $lo))->post(route($approvalRoute, $lo),
            array_replace($confirmation, ['confirm_signature' => '0']))->assertSessionHasErrors('confirm_signature');
        $this->assertSame('Draft', $lo->fresh()->lo_status);
        $this->actingAs($approver)->post(route($approvalRoute, $lo), $confirmation)
            ->assertRedirect(route($higher ? 'bendahari.lo.index' : 'kj.lo.index'));

        $lo->refresh();
        $this->assertSame('Generated', $lo->lo_status);
        $authorization = $lo->document_details['authorization'];
        $this->assertSame($approver->getKey(), $authorization['user_id']);
        $this->assertSame(hash('sha256', $png), $authorization['signature_sha256']);
        $this->assertSame(hash('sha256', Storage::disk('local')->get($lo->lo_file_path)), $authorization['pdf_sha256']);
        $this->assertArrayNotHasKey('image', $authorization);
        $this->assertNotEmpty($authorization['signed_at']);
        $this->assertSame('LO_Generated', $request->fresh()->request_status);
        $this->assertStringEndsWith('.approved.pdf', $lo->lo_file_path);
        Storage::disk('local')->assertExists($lo->lo_file_path);
        Storage::disk('local')->assertMissing($draftPath);
        $this->assertStringStartsWith('%PDF-', Storage::disk('local')->get($lo->lo_file_path));
        $this->assertEquals(0, $budget->fresh()->reserved_amount);
        $this->assertEquals($amount, $budget->fresh()->used_amount);
        $this->actingAs($users[$rightRole])->post(route($approvalRoute, $lo), $confirmation)->assertStatus(409);
        $this->assertEquals($amount, $budget->fresh()->used_amount);
        $finalPdf = Storage::disk('local')->get($lo->lo_file_path);
        $this->actingAs($approver)->post(route('profile.signature.store'), [
            'signature_mode' => 'upload',
            'signature_file' => \Illuminate\Http\UploadedFile::fake()->createWithContent('signature.png', $png),
            'current_password' => 'password123',
        ])->assertRedirect(route('profile.show'));
        $this->assertSame($finalPdf, Storage::disk('local')->get($lo->lo_file_path));
        $this->actingAs($users['ptj'])->get(route('profile.signature.show'))->assertForbidden();
        $this->actingAs($users['ptj'])->get(route('ptj.orders.local-order', $lo))->assertOk();

        // Real delivery submission on both procurement routes creates a unique IR.
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadHTML('<p>Demonstration delivery document</p>')->output();
        $deliveryPayload = fn () => ['delivery_date' => now()->toDateString(),
            'do_number' => 'DO-TEST', 'vendor_rating' => 4,
            'do_pdf' => \Illuminate\Http\UploadedFile::fake()->createWithContent('do.pdf', $pdf),
            'invoice_pdf' => \Illuminate\Http\UploadedFile::fake()->createWithContent('invoice.pdf', $pdf)];
        $deliveryRoute = route('ptj.orders.store-delivery', $lo);
        $this->post($deliveryRoute, $deliveryPayload())->assertSessionHasErrors('invoice_reference');
        $this->assertDatabaseMissing('delivery_orders', ['local_order_id' => $lo->getKey()]);
        $this->post($deliveryRoute, $deliveryPayload() + ['invoice_reference' => 'SUPPLIER-INV-TEST'])
            ->assertRedirect(route('ptj.orders.index'));
        $delivery = $lo->deliveryOrder()->firstOrFail();
        $this->assertSame('SUPPLIER-INV-TEST', $delivery->invoice_reference);
        $this->assertSame('IR-' . now()->year . '-' . str_pad((string) $delivery->getKey(), 6, '0', STR_PAD_LEFT), $delivery->ir_number);
        $this->assertSame('Pending', $delivery->invoice_verification_status);
        $this->assertSame('Pending', $delivery->payment_status);
        Storage::disk('local')->assertExists($delivery->invoice_pdf_path);
    }

    public function test_finance_officer_access_is_limited_to_assigned_ptj(): void
    {
        $own = $this->scenario(false);
        $other = $this->scenario(true);
        $own['request']->update(['request_title' => 'Own PTJ LO ' . $own['request']->getKey()]);
        $other['request']->update(['request_title' => 'Other PTJ LO ' . $other['request']->getKey()]);

        $officer = $own['users']['finance_officer'];
        $officer->update(['finance_permission' => 'preparer']);
        $officer->refresh();
        $otherOfficer = $other['users']['finance_officer'];
        $generatePayload = [
            'required_delivery_date' => now()->addDays(10)->toDateString(),
            'unit_prices' => [$own['item']->getKey() => $own['amount'] / 2],
        ];
        $this->actingAs($officer)->get(route('finance.lo.index'))
            ->assertOk()->assertSee($own['request']->request_title)
            ->assertDontSee($other['request']->request_title);
        $this->get(route('finance.lo.draft', $own['request']))->assertOk();
        $this->get(route('finance.lo.draft', $other['request']))->assertForbidden();
        $this->post(route('finance.lo.generate', $other['request']), [])->assertForbidden();

        $this->post(route('finance.lo.generate', $own['request']), $generatePayload)
            ->assertRedirect(route('finance.lo.index', ['tab' => 'prepared']));
        $lo = LocalOrder::where('procurement_request_id', $own['request']->getKey())->firstOrFail();
        $this->get(route('finance.lo.pdf', $lo))->assertOk();
        $this->actingAs($otherOfficer)->get(route('finance.lo.index', ['tab' => 'prepared']))
            ->assertOk()->assertDontSee($lo->lo_number);
        $this->get(route('finance.lo.pdf', $lo))->assertForbidden();

        // Even a previously mapped approver cannot access LO preparation.
        $officer->update(['finance_permission' => 'approver']);
        $this->actingAs($officer->fresh())->get(route('finance.lo.index'))->assertForbidden();
        $this->get(route('finance.lo.draft', $own['request']))->assertForbidden();
        $this->post(route('finance.lo.generate', $own['request']), $generatePayload)->assertForbidden();
        $this->get(route('finance.lo.pdf', $lo))->assertForbidden();

        $officer->update(['ptj_id' => null]);
        $this->actingAs($officer->fresh())->get(route('finance_officer.dashboard'))
            ->assertOk()->assertSee('Approve Vouchers')->assertDontSee('Local Order Preparation');
        $this->get(route('finance.lo.index'))->assertForbidden();
        $this->get(route('finance.lo.draft', $other['request']))->assertForbidden();
        $this->post(route('finance.lo.generate', $other['request']), [])->assertForbidden();
        $this->get(route('finance.lo.pdf', $lo))->assertForbidden();

        // An unassigned preparer also has no LO access.
        $officer->update(['finance_permission' => 'preparer']);
        $this->actingAs($officer->fresh())->get(route('finance.lo.index'))->assertForbidden();
        $this->get(route('finance.lo.draft', $own['request']))->assertForbidden();
        $this->post(route('finance.lo.generate', $own['request']), $generatePayload)->assertForbidden();
        $this->get(route('finance.lo.pdf', $lo))->assertForbidden();
    }

    public function test_lower_value_local_order(): void
    {
        $this->exercise(false);
    }

    public function test_higher_value_local_order(): void
    {
        $this->exercise(true);
    }
}

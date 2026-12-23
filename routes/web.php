<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProcurementController;
use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\ExecutionController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\VerifierController;
use App\Http\Controllers\SupportingDocumentController;
use App\Http\Controllers\JkshBController;
use App\Models\LocalOrder;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Route
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return redirect()->route('login');
});

/*
|--------------------------------------------------------------------------
| General Authenticated Dashboard Route
|--------------------------------------------------------------------------
|
| Redirect users to the correct dashboard based on their role.
|
*/

Route::get('/dashboard', function () {

    $user = auth()->user();

    return match ($user->role) {
        'ptj' => redirect()->route('ptj.dashboard'),
        'verifier' => redirect()->route('verifier.dashboard'),
        'kj' => redirect()->route('kj.dashboard'),
        'finance_officer' => redirect()->route('finance_officer.dashboard'),
        'urus_setia' => redirect()->route('urus_setia.jksh-b.index'),
        'bendahari' => redirect()->route('bendahari.dashboard'),
        'admin' => redirect()->route('admin.dashboard'),
        default => abort(403, 'Invalid user role.'),
    };

})->middleware('auth')->name('dashboard');


/*
|--------------------------------------------------------------------------
| PTJ Dashboard
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:ptj'])->group(function () {

    Route::get(
        '/ptj/dashboard',
        [ProcurementController::class, 'dashboard']
    )->name('ptj.dashboard');

});


/*
|--------------------------------------------------------------------------
| NEW: PTJ Verifier Dashboard
|--------------------------------------------------------------------------
|
| Only users with the verifier role can access this dashboard.
| Procurement verification functions will be implemented later.
|
*/

Route::middleware(['auth', 'role:verifier'])->group(function () {

    Route::view(
        '/verifier/dashboard',
        'dashboards.verifier'
    )->name('verifier.dashboard');

});


/*
|--------------------------------------------------------------------------
| Ketua Jabatan Dashboard
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:kj'])->group(function () {

    Route::get(
        '/kj/dashboard',
        [ApprovalController::class, 'kjDashboard']
    )->name('kj.dashboard');

});


/*
|--------------------------------------------------------------------------
| NEW: Finance Officer Dashboard
|--------------------------------------------------------------------------
|
| Only users with the finance_officer role can access this dashboard.
| Local Order preparation functions will be implemented later.
|
*/

Route::middleware(['auth', 'role:finance_officer'])
    ->get(
        '/finance-officer/dashboard',
        fn () => view('dashboards.financeOfficer')
    )
    ->name('finance_officer.dashboard');


/*
|--------------------------------------------------------------------------
| Bendahari Dashboard
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:bendahari'])->group(function () {

    Route::get(
        '/bendahari/dashboard',
        [ApprovalController::class, 'bendahariDashboard']
    )->name('bendahari.dashboard');

});


/*
|--------------------------------------------------------------------------
| System Administrator Dashboard
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:admin'])->group(function () {

    Route::get(
        '/admin/dashboard',
        [UserController::class, 'dashboard']
    )->name('admin.dashboard');

});


/*
|--------------------------------------------------------------------------
| Module 1: Manage Profile
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {

    // View profile
    Route::get(
        '/profile',
        [ProfileController::class, 'show']
    )->name('profile.show');

    // Edit profile
    Route::get(
        '/profile/edit',
        [ProfileController::class, 'edit']
    )->name('profile.edit');

    // Save profile changes
    Route::patch(
        '/profile',
        [ProfileController::class, 'update']
    )->name('profile.update');

});


// Personal signatures are accessible only to their authenticated owner.
Route::middleware(['auth', 'role:kj,bendahari'])->group(function () {
    Route::get('/profile/electronic-signature', [\App\Http\Controllers\ElectronicSignatureController::class, 'show'])->name('profile.signature.show');
    Route::post('/profile/electronic-signature', [\App\Http\Controllers\ElectronicSignatureController::class, 'store'])->name('profile.signature.store');
});

/*
|--------------------------------------------------------------------------
| Protected supplier evidence (Part 2A)
|--------------------------------------------------------------------------
| Uploaded SSM, MOF and bank-statement PDFs are never served from public disk.
*/
Route::middleware(['auth', 'role:ptj,verifier,kj,urus_setia,bendahari'])
    ->get(
        '/procurement-supporting-documents/{vendorQuotation}/{document}',
        [SupportingDocumentController::class, 'show']
    )
    ->where('document', 'ssm_certificate|mof_certificate|bank_statement')
    ->name('procurement.supporting-document.show');

    Route::middleware([
        'auth',
        'role:ptj,verifier,kj,finance_officer,bendahari'
    ])->get(
        '/procurement-quotations/{vendorQuotation}/pdf',
        [ProcurementController::class, 'viewQuotation']
    )->name('procurement.quotation.show');

/*
|--------------------------------------------------------------------------
| Module 2: Manage Procurement Request
|--------------------------------------------------------------------------
|
| PTJ Administrative Staff only.
|
*/

Route::middleware(['auth', 'role:ptj'])
    ->prefix('ptj/procurement')
    ->name('ptj.procurement.')
    ->group(function () {

        // B1: View Procurement Request List
        Route::get(
            '/',
            [ProcurementController::class, 'index']
        )->name('index');

        // B2: New Procurement Request Form
        Route::get(
            '/create',
            [ProcurementController::class, 'create']
        )->name('create');

        // B2: Submit New Procurement Request
        Route::post(
            '/',
            [ProcurementController::class, 'store']
        )->name('store');

        // B3: View Request Details
        Route::get(
            '/{procurementRequest}',
            [ProcurementController::class, 'show']
        )->name('show');

        // B4: Edit Returned Request
        Route::get(
            '/{procurementRequest}/edit',
            [ProcurementController::class, 'edit']
        )->name('edit');

        // B4: Update and Resubmit
        Route::put(
            '/{procurementRequest}',
            [ProcurementController::class, 'update']
        )->name('update');


        // Stage 2: PTJ Quotation Evaluation
        Route::get(
            '/{procurementRequest}/evaluate',
            [ProcurementController::class, 'evaluateQuotations']
        )->name('evaluate');

        // Stage 2: Save PTJ Proposed Vendor
        Route::post(
            '/{procurementRequest}/proposal',
            [ProcurementController::class, 'saveProposedQuotation']
        )->name('proposal.save');


        // Stage 2: Submit Draft Request to PTJ Verifier
        Route::post(
            '/{procurementRequest}/submit-verifier',
            [ProcurementController::class, 'submitToVerifier']
        )->name('submit-verifier');



    });



/*
|--------------------------------------------------------------------------
| MODULE 4 — MANAGE APPROVAL
| PTJ Verifier Approval Workflow
|--------------------------------------------------------------------------
|
| Verifier can:
| 1. View pending verification requests.
| 2. Review procurement request details.
| 3. Verify and forward to KJ.
| 4. Return request to PTJ for correction.
|
*/

Route::middleware(['auth', 'role:verifier'])
    ->prefix('verifier/approvals')
    ->name('verifier.approvals.')
    ->group(function () {

        // Pending Verification List
        Route::get(
            '/',
            [VerifierController::class, 'index']
        )->name('index');

        // Review Procurement Request
        Route::get(
            '/{procurementRequest}',
            [VerifierController::class, 'show']
        )->name('show');

        // Verify and Forward to KJ
        Route::post(
            '/{procurementRequest}/forward',
            [VerifierController::class, 'forward']
        )->name('forward');

        // Return to PTJ for Correction
        Route::post(
            '/{procurementRequest}/return',
            [VerifierController::class, 'returnForCorrection']
        )->name('return');

    });





/*
|--------------------------------------------------------------------------
| Module 4: Manage Approval
|--------------------------------------------------------------------------
|
| Phase A: Ketua Jabatan Review & Decision
|
*/

Route::middleware(['auth', 'role:kj'])
    ->prefix('kj/approvals')
    ->name('kj.approvals.')
    ->group(function () {

        // B1: Pending Approval List
        Route::get(
            '/',
            [ApprovalController::class, 'index']
        )->name('index');

        // B3: Approval History
        Route::get(
            '/history',
            [ApprovalController::class, 'history']
        )->name('history');

        // B3: Approval History Details
        Route::get(
            '/history/{approval}',
            [ApprovalController::class, 'historyDetails']
        )->name('history.details');

        // B1: Review Request
        Route::get(
            '/{procurementRequest}',
            [ApprovalController::class, 'show']
        )->name('show');

        // B2: Approve
        Route::post(
            '/{procurementRequest}/approve',
            [ApprovalController::class, 'approve']
        )->name('approve');

        // A1: Reject
        Route::post(
            '/{procurementRequest}/reject',
            [ApprovalController::class, 'reject']
        )->name('reject');

        // A2: Return for Edit
        Route::post(
            '/{procurementRequest}/return-edit',
            [ApprovalController::class, 'returnForEdit']
        )->name('return-edit');





        

    });


/*
|--------------------------------------------------------------------------
| Module 4: Bendahari Review & Decision
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:bendahari'])
    ->prefix('bendahari/approvals')
    ->name('bendahari.approvals.')
    ->group(function () {

        Route::get(
            '/',
            [ApprovalController::class, 'bendahariIndex']
        )->name('index');

        Route::get(
            '/history',
            [ApprovalController::class, 'bendahariHistory']
        )->name('history');

        Route::get(
            '/history/{approval}',
            [ApprovalController::class, 'bendahariHistoryDetails']
        )->name('history.details');

        Route::get(
            '/{procurementRequest}',
            [ApprovalController::class, 'bendahariShow']
        )->name('show');

        Route::post(
            '/{procurementRequest}/approve',
            fn () => abort(409, 'The old Bendahari RQ approval workflow is disabled pending revised procurement routing.')
        )->name('approve');

        Route::post(
            '/{procurementRequest}/reject',
            fn () => abort(409, 'The old Bendahari RQ decision workflow is disabled pending revised procurement routing.')
        )->name('reject');

        // JKSH B verification/return are NOT the old direct RQ approve/reject actions.
        Route::post(
            '/{procurementRequest}/verify-jksh',
            [JkshBController::class, 'verify']
        )->name('jksh.verify');

        Route::post(
            '/{procurementRequest}/return-jksh',
            [JkshBController::class, 'returnForCorrection']
        )->name('jksh.return');

        // Use the same shared Bendahari approvalDetails view in read-only mode.
        Route::get(
            '/jksh-history/{procurementRequest}',
            [ApprovalController::class, 'bendahariJkshHistoryDetails']
        )->name('jksh.history.details');

    });


/*
|--------------------------------------------------------------------------
| Module 4: JKSH B (higher-value Direct Purchase ONLY)
| The existing <= RM20k Finance Officer / KJ LO routing stays unchanged.
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:urus_setia'])
    ->prefix('urus-setia/jksh-b')
    ->name('urus_setia.jksh-b.')
    ->group(function () {
        Route::get('/', [JkshBController::class, 'secretaryIndex'])->name('index');
        Route::get('/{procurementRequest}', [JkshBController::class, 'show'])->name('show');
        Route::post('/{procurementRequest}/record', [JkshBController::class, 'store'])->name('record');
    });

// Compatibility: older /bendahari/jksh-b bookmarks use the existing approval UI.
Route::middleware(['auth', 'role:bendahari'])
    ->get('/bendahari/jksh-b', [JkshBController::class, 'bendahariIndex'])
    ->name('bendahari.jksh-b.index');

// File routes protected by the same role AND higher-value request checks.
Route::middleware(['auth', 'role:urus_setia,bendahari'])
    ->prefix('jksh-b/documents')
    ->name('jksh-b.documents.')
    ->group(function () {
        Route::get('/{procurementRequest}/evidence', [JkshBController::class, 'evidence'])->name('evidence');
        Route::get('/{procurementRequest}/quotation/{vendorQuotation}', [JkshBController::class, 'quotation'])
            ->name('quotation');
    });

/*
|--------------------------------------------------------------------------
| Module 5A: Manage Order Execution
|--------------------------------------------------------------------------
|
| PTJ Active Orders and Local Order Generation
| Existing functionality preserved for now.
| LO responsibility will be changed in a later stage.
|
*/

Route::middleware(['auth', 'role:ptj'])
    ->prefix('ptj/orders')
    ->name('ptj.orders.')
    ->group(function () {

        // B1: View Active Order List
        Route::get(
            '/',
            [ExecutionController::class, 'activeOrders']
        )->name('index');

        // Legacy PTJ LO preparation is disabled.
        Route::get(
            '/{procurementRequest}/draft-lo',
            fn () => abort(403, 'Only authorized Finance Officers can prepare Local Orders.')
        )->name('draft-lo');

        // Legacy PTJ LO generation is disabled.
        Route::post(
            '/{procurementRequest}/generate-lo',
            fn () => abort(403, 'Only authorized Finance Officers can generate Local Orders.')
        )->name('generate-lo');

        // View Generated Local Order Document
        Route::get(
            '/local-order/{localOrder}',
            [ExecutionController::class, 'showLocalOrder']
        )->name('local-order');

        // View Delivery Order PDF
        Route::get(
            '/delivery-order/{deliveryOrder}',
            [ExecutionController::class, 'viewMyDeliveryOrder']
        )->name('delivery-order');

        // View Vendor Invoice PDF
        Route::get(
            '/invoice/{deliveryOrder}',
            [ExecutionController::class, 'viewMyInvoice']
        )->name('invoice');

        /*
        |--------------------------------------------------------------------------
        | Module 5B: Confirm Delivery
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/local-order/{localOrder}/confirm-delivery',
            [ExecutionController::class, 'confirmDelivery']
        )->name('confirm-delivery');

        Route::post(
            '/local-order/{localOrder}/confirm-delivery',
            [ExecutionController::class, 'storeDelivery']
        )->name('store-delivery');

    });


/*
|--------------------------------------------------------------------------
| Module 5C: Bendahari Payment Processing
|--------------------------------------------------------------------------
|
| Existing payment-status simulation is preserved.
|
*/

Route::middleware(['auth', 'role:bendahari'])
    ->prefix('bendahari/payments')
    ->name('bendahari.payments.')
    ->group(function () {

        // Pending Payments
        Route::get(
            '/',
            [ExecutionController::class, 'pendingPayments']
        )->name('index');

        // Keep /history before /{deliveryOrder}
        Route::get(
            '/history',
            [ExecutionController::class, 'paymentHistory']
        )->name('history');

        // Payment Details
        Route::get(
            '/{deliveryOrder}',
            [ExecutionController::class, 'paymentDetails']
        )->name('show');

        // Mark as Paid
        Route::post(
            '/{deliveryOrder}/mark-paid',
            [ExecutionController::class, 'markAsPaid']
        )->name('mark-paid');

        // Payment voucher and simulated payment evidence (Bendahari only)
        Route::get('/{deliveryOrder}/voucher', [ExecutionController::class, 'viewPaymentVoucher'])->name('voucher.view');
        Route::get('/{deliveryOrder}/voucher/download', [ExecutionController::class, 'downloadPaymentVoucher'])->name('voucher.download');
        Route::post('/{deliveryOrder}/evidence', [ExecutionController::class, 'uploadPaymentEvidence'])->name('evidence.upload');
        Route::get('/{deliveryOrder}/evidence', [ExecutionController::class, 'viewPaymentEvidence'])->name('evidence.view');

        // View Local Order
        Route::get(
            '/{deliveryOrder}/local-order',
            [ExecutionController::class, 'viewPaymentLocalOrder']
        )->name('local-order');

        // View Delivery Order
        Route::get(
            '/{deliveryOrder}/delivery-order',
            [ExecutionController::class, 'viewDeliveryOrderDocument']
        )->name('delivery-order');

        // View Invoice
        Route::get(
            '/{deliveryOrder}/invoice',
            [ExecutionController::class, 'viewInvoiceDocument']
        )->name('invoice');

    });


/*
|--------------------------------------------------------------------------
| Module 5C — department invoice review and voucher preparation
|--------------------------------------------------------------------------
*/
foreach ([
    ['kj', 'kj/invoices', 'kj.invoices.'],
    ['ptj', 'ptj/invoices', 'ptj.invoices.'],
    ['finance_officer', 'finance-officer/vouchers', 'finance.vouchers.'],
] as [$role, $uri, $name]) {
    Route::middleware(['auth', 'role:' . $role])->prefix($uri)->name($name)
        ->group(function () use ($role) {
            Route::get('/', [ExecutionController::class, 'invoiceWorkflowQueue'])->name('index');
            Route::get('/{deliveryOrder}', [ExecutionController::class, 'paymentDetails'])->name('show');
            Route::get('/{deliveryOrder}/local-order', [ExecutionController::class, 'viewPaymentLocalOrder'])->name('local-order');
            Route::get('/{deliveryOrder}/delivery-order', [ExecutionController::class, 'viewDeliveryOrderDocument'])->name('delivery-order');
            Route::get('/{deliveryOrder}/invoice', [ExecutionController::class, 'viewInvoiceDocument'])->name('invoice');
            if ($role === 'kj') {
                Route::post('/{deliveryOrder}/decision', [ExecutionController::class, 'decideInvoice'])->name('decision');
            } elseif ($role === 'ptj') {
                Route::post('/{deliveryOrder}/resubmit', [ExecutionController::class, 'resubmitInvoice'])->name('resubmit');
            } else {
                Route::post('/{deliveryOrder}/voucher/approve', [ExecutionController::class, 'approvePaymentVoucher'])->name('voucher.approve');
                Route::post('/{deliveryOrder}/voucher/generate', [ExecutionController::class, 'generatePaymentVoucher'])->name('voucher.generate');
                Route::get('/{deliveryOrder}/voucher', [ExecutionController::class, 'viewPaymentVoucher'])->name('voucher.view');
                Route::get('/{deliveryOrder}/voucher/download', [ExecutionController::class, 'downloadPaymentVoucher'])->name('voucher.download');
            }
        });
}

/*
|--------------------------------------------------------------------------
| Module 6: Manage User
|--------------------------------------------------------------------------
|
| System Administrator only.
|
*/

Route::middleware(['auth', 'role:admin'])
    ->prefix('admin/users')
    ->name('admin.users.')
    ->group(function () {

        // B1: View User Directory
        Route::get(
            '/',
            [UserController::class, 'index']
        )->name('index');

        // B2: Add New User
        Route::get(
            '/create',
            [UserController::class, 'create']
        )->name('create');

        // Register User
        Route::post(
            '/',
            [UserController::class, 'store']
        )->name('store');

        // B3: Update User Role / Department
        Route::put(
            '/{user}',
            [UserController::class, 'update']
        )->name('update');

        // Live User Registration Validation
        Route::get(
            '/check-availability',
            [UserController::class, 'checkAvailability']
        )->name('check-availability');

        // B4: Deactivate / Reactivate User
        Route::patch(
            '/{user}/status',
            [UserController::class, 'updateStatus']
        )->name('status');

    });


/*
|--------------------------------------------------------------------------
| Module 7: Generate Report
|--------------------------------------------------------------------------
|
| Existing reporting routes remain unchanged.
| New role-specific report permissions are not added in Stage 1.
|
*/

Route::middleware('auth')
    ->prefix('report')
    ->name('report.')
    ->group(function () {

        Route::get(
            '/',
            [ReportController::class, 'index']
        )->name('index');

    });


/*
|--------------------------------------------------------------------------
| Module 5 — Finance Officer Local Orders
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:finance_officer'])
    ->prefix('finance-officer/local-orders')
    ->name('finance.lo.')
    ->group(function () {

        Route::get(
            '/',
            [ExecutionController::class, 'financeLOQueue']
        )->name('index');

        Route::get(
            '/{procurementRequest}/draft',
            [ExecutionController::class, 'draftLO']
        )->name('draft');

        Route::post(
            '/{procurementRequest}/generate',
            [ExecutionController::class, 'generateLO']
        )->name('generate');

        Route::get(
            '/pdf/{localOrder}',
            [ExecutionController::class, 'showLocalOrder']
        )->name('pdf');
    });


/*
|--------------------------------------------------------------------------
| Module 5 — Higher-value Local Order approval (separate from JKSH B)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:bendahari'])
    ->prefix('bendahari/local-orders')
    ->name('bendahari.lo.')
    ->group(function () {
        Route::get('/', [ExecutionController::class, 'bendahariLocalOrders'])->name('index');
        Route::get('/{localOrder}/review', [ExecutionController::class, 'reviewBendahariLocalOrder'])->name('show');
        Route::get('/pdf/{localOrder}', [ExecutionController::class, 'showLocalOrder'])->name('pdf');
        Route::post('/{localOrder}/approve', [ExecutionController::class, 'approveBendahariLocalOrder'])->name('approve');
    });

/*
|--------------------------------------------------------------------------
| Module 4 — KJ Local Order Approval
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:kj'])
    ->prefix('kj/local-orders')
    ->name('kj.lo.')
    ->group(function () {

        Route::get(
            '/',
            [ApprovalController::class, 'kjLocalOrders']
        )->name('index');

        Route::get(
            '/pdf/{localOrder}',
            [ExecutionController::class, 'showLocalOrder']
        )->name('pdf');

        Route::get('/{localOrder}/review', [ApprovalController::class, 'reviewLocalOrder'])->name('show');

        Route::post(
            '/{localOrder}/approve',
            [ApprovalController::class, 'approveLocalOrder']
        )->name('approve');
    });



/*
|--------------------------------------------------------------------------
| Breeze Authentication Routes
|--------------------------------------------------------------------------
*/

require __DIR__.'/auth.php';

<?php

namespace Tests\Unit;

use App\Models\VendorQuotation;
use App\Services\HigherValueSupportingDocuments;
use App\Services\ProcurementValueClassifier;
use PHPUnit\Framework\TestCase;

class HigherValueSupportingDocumentsTest extends TestCase
{
    public function test_all_three_supporting_documents_have_database_fields(): void
    {
        $this->assertSame([
            'ssm_certificate' => 'ssm_certificate_path',
            'mof_certificate' => 'mof_certificate_path',
            'bank_statement' => 'bank_statement_path',
        ], HigherValueSupportingDocuments::DOCUMENT_FIELDS);

        $quotation = new VendorQuotation;
        foreach (HigherValueSupportingDocuments::DOCUMENT_FIELDS as $column) {
            $this->assertTrue($quotation->isFillable($column));
        }
    }

    public function test_validation_rules_require_pdf_uploads_at_most_five_mb(): void
    {
        $rules = HigherValueSupportingDocuments::rules('quotations');
        $this->assertCount(3, $rules);
        foreach (HigherValueSupportingDocuments::DOCUMENT_FIELDS as $field => $column) {
            $this->assertSame(
                ['nullable', 'file', 'mimes:pdf', 'max:5120'],
                $rules["quotations.*.{$field}"]
            );
        }
    }

    public function test_documents_are_required_for_the_higher_value_category(): void
    {
        $this->assertSame('lower', ProcurementValueClassifier::category('19000.00', '19500.00'));
        $this->assertSame('higher', ProcurementValueClassifier::category('19000.00', '21000.00'));
        $this->assertSame('higher', ProcurementValueClassifier::category('25000.00', '19000.00'));
        $this->assertSame('lower', ProcurementValueClassifier::category('20000.00', '20000.00'));
        $this->assertSame('higher', ProcurementValueClassifier::category('20000.00', '20000.01'));
    }
}

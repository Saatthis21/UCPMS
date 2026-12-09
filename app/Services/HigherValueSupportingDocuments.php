<?php

namespace App\Services;

use App\Models\ProcurementRequest;
use App\Models\VendorQuotation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Part 2A — supplier evidence.  Private storage: storage/app/private.
 * Never include these documents in a Gemini request or public storage URLs.
 */
final class HigherValueSupportingDocuments
{
    public const DOCUMENT_FIELDS = [
        'ssm_certificate' => 'ssm_certificate_path',
        'mof_certificate' => 'mof_certificate_path',
        'bank_statement' => 'bank_statement_path',
    ];

    public const DOCUMENT_LABELS = [
        'ssm_certificate' => 'SSM registration certificate',
        'mof_certificate' => 'MOF registration certificate',
        'bank_statement' => 'recent bank statement (at least one month)',
    ];

    public static function rules(string $root): array
    {
        $rules = [];
        foreach (self::DOCUMENT_FIELDS as $input => $column) {
            $rules["{$root}.*.{$input}"] = ['nullable', 'file', 'mimes:pdf', 'max:5120'];
        }
        return $rules;
    }

    /**
     * Use the quotation's own ID to build the private storage path.
     * $newPaths / $oldPaths are transaction cleanup lists maintained by caller.
     * If vendor identity changes, old supplier evidence must not carry over.
     */
    public static function storeForQuotation(
        Request $request,
        VendorQuotation $quotation,
        string $prefix,
        array &$newPaths,
        array &$oldPaths,
        bool $vendorChanged = false
    ): void {
        $changes = [];
        foreach (self::DOCUMENT_FIELDS as $input => $column) {
            $previous = $quotation->{$column};
            if ($vendorChanged) {
                if ($previous) {
                    $oldPaths[] = $previous;
                }
                $changes[$column] = null;
            }

            $file = $request->file("{$prefix}.{$input}");
            if (!$file) {
                continue;
            }

            $path = $file->store(
                'procurement/supporting-documents/'
                    . $quotation->procurement_request_id . '/' . $quotation->quotation_id,
                'local'
            );
            if (!$path) {
                throw new \RuntimeException('Could not store the supporting document.');
            }
            $newPaths[] = $path;
            if (!$vendorChanged && $previous) {
                $oldPaths[] = $previous;
            }
            $changes[$column] = $path;
        }
        if ($changes) {
            $quotation->update($changes);
        }
    }

    /**
     * Validates all three documents for each submitted vendor when the
     * conservative max(estimate, selected quotation) rule exceeds RM20k.
     * Called AFTER new upload paths are saved, BEFORE status/budget changes.
     */
    public static function ensureComplete(
        ProcurementRequest $request,
        int|float|string $selectedAmount
    ): void {
        if (ProcurementValueClassifier::category(
            $request->estimated_amount, $selectedAmount
        ) !== 'higher') {
            return;
        }

        foreach ($request->quotations()->with('vendor')->get() as $quotation) {
            foreach (self::DOCUMENT_FIELDS as $input => $column) {
                $path = $quotation->{$column};
                if (!$path || !Storage::disk('local')->exists($path)) {
                    $vendorName = $quotation->vendor?->company_name
                        ?: 'Vendor quotation ID ' . $quotation->quotation_id;
                    throw ValidationException::withMessages([
                        'supporting_documents' => 'Higher-value procurement requires '
                            . self::DOCUMENT_LABELS[$input]
                            . ' for ' . $vendorName . '. Upload the missing PDF before submitting.',
                    ]);
                }
            }
        }
    }
}

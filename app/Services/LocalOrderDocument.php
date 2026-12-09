<?php

namespace App\Services;

use App\Models\LocalOrder;
use App\Models\ProcurementRequest;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

final class LocalOrderDocument
{
    /**
     * New lower-value PDFs are private like higher-value PDFs.
     * Legacy lower-value PDFs remain on the public disk; no historical file is moved.
     */
    public static function disk(?string $path): string
    {
        return HigherValueLocalOrder::isPrivatePdfPath($path)
            || ($path !== null && str_starts_with($path, 'local_orders/lower_value/')
                && !str_contains($path, '..') && str_ends_with($path, '.pdf'))
            ? 'local' : 'public';
    }

    public static function details(ProcurementRequest $request, ?string $signatureProfile): array
    {
        $request->loadMissing(['ptjDepartment', 'user', 'selectedQuotation.vendor']);
        $vendor = $request->selectedQuotation->vendor;

        return [
            'vendor_name' => $vendor->company_name,
            'vendor_code' => $vendor->vendor_code,
            'vendor_address' => $vendor->vendor_address,
            'vendor_ssm' => $vendor->ssm_number,
            'department_name' => $request->ptjDepartment->department_name,
            'department_code' => $request->ptjDepartment->department_code,
            'requester' => $request->user->user_name,
            'request_reference' => 'REQ-' . str_pad((string) $request->getKey(), 4, '0', STR_PAD_LEFT),
            'quotation_reference' => $request->selectedQuotation->quotation_reference_number,
            'request_title' => $request->request_title,
            'signature_profile' => $signatureProfile,
        ];
    }

    // Earlier Phase 1 drafts have a preparer audit record but no preparer snapshot.
    public static function withPreparer(LocalOrder $lo, array $details): array
    {
        if (!empty($details['prepared_by_name'])) {
            return $details;
        }
        $log = \App\Models\AuditLog::where('procurement_request_id', $lo->procurement_request_id)
            ->where('action', 'Finance Officer Generated Draft LO')
            ->where('description', 'like', '%' . $lo->lo_number . '%')
            ->with('user')->latest('audit_log_id')->first();
        if ($log && $log->user) {
            $details['prepared_by_user_id'] = (int) $log->user_id;
            $details['prepared_by_name'] = $log->user->user_name;
            $details['prepared_by_role'] = 'Finance Officer';
            $details['prepared_at'] = $log->created_at?->toDateTimeString();
        }
        return $details;
    }

    public static function storedItems(LocalOrder $lo): array
    {
        return $lo->items()->orderBy('local_order_item_id')->get()->map(fn ($item) => [
            'request_item_id' => (int) $item->request_item_id,
            'item_name' => $item->item_name,
            'item_description' => $item->item_description,
            'quantity' => (int) $item->quantity,
            'unit_price' => $item->unit_price,
            'line_total' => $item->line_total,
        ])->all();
    }

    public static function validateItems(array $lines, ProcurementRequest $request): void
    {
        $requestItems = $request->items()->get()->keyBy('request_item_id');
        $seen = [];
        $total = 0;

        foreach ($lines as $line) {
            $id = (int) ($line['request_item_id'] ?? 0);
            $item = $requestItems->get($id);
            $quantity = (int) ($line['quantity'] ?? 0);
            $price = ProcurementValueClassifier::cents($line['unit_price'] ?? -1);
            abort_unless($item && !isset($seen[$id]) && $quantity > 0
                && $quantity === (int) $item->quantity && $price >= 0, 409,
                'The stored LO itemization is invalid or has changed.');
            $seen[$id] = true;
            $lineCents = $price * $quantity;
            abort_unless($lineCents === ProcurementValueClassifier::cents($line['line_total'] ?? -1), 409,
                'The stored LO line total is inconsistent.');
            $total += $lineCents;
        }
        abort_unless(count($seen) > 0 && count($seen) === $requestItems->count()
            && $total === ProcurementValueClassifier::cents($request->approved_amount), 409,
            'The stored LO itemization does not match the approved quotation total.');
    }

    /** Phase 1 retains the existing demonstration preparation signature mechanism. */
    public static function preparationSignature(?string $key): ?array
    {
        if ($key === null) {
            return null;
        }
        $profile = config('ucpms_lo_signatures.profiles.' . $key);
        abort_unless(is_array($profile) && !empty($profile['path']), 409,
            'The LO signature selection is invalid.');
        $disk = Storage::disk('local');
        abort_unless($disk->exists($profile['path']), 409, 'The preparation signature file is missing.');

        return [
            'image' => 'data:image/png;base64,' . base64_encode($disk->get($profile['path'])),
            'label' => $profile['signatory_name'],
        ];
    }

    public static function authorization(User $user): array
    {
        return [
            'name' => $user->user_name,
            'designation' => $user->role === 'kj' ? 'Ketua Jabatan' : 'Bendahari',
            'date' => now()->format('d/m/Y H:i'),
        ];
    }

    public static function render(
        array $details,
        array $items,
        string $number,
        string $date,
        ?string $requiredDeliveryDate,
        int $totalCents,
        ?array $authorization = null,
        ?array $preparationSignature = null
    ): string {
        return Pdf::loadView('execution.localOrder', [
            'details' => $details,
            'loItems' => $items,
            'loNumber' => $number,
            'loDate' => $date,
            'requiredDeliveryDate' => $requiredDeliveryDate,
            'totalAmount' => $totalCents / 100,
            'amountWords' => self::amountWords($totalCents),
            'authorization' => $authorization,
            'preparationSignature' => $preparationSignature,
        ])->setPaper('a4', 'portrait')->output();
    }

    public static function amountWords(int $cents): string
    {
        if ($cents < 0) {
            throw new \InvalidArgumentException('LO amount cannot be negative.');
        }

        $ringgit = intdiv($cents, 100);
        $sen = $cents % 100;
        return ucfirst(self::malayNumber($ringgit)) . ' ringgit'
            . ($sen ? ' dan ' . self::malayNumber($sen) . ' sen' : '') . ' sahaja';
    }

    private static function malayNumber(int $number): string
    {
        $digits = ['sifar', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'lapan', 'sembilan'];
        if ($number < 10) {
            return $digits[$number];
        }
        if ($number === 10) {
            return 'sepuluh';
        }
        if ($number === 11) {
            return 'sebelas';
        }
        if ($number < 20) {
            return $digits[$number - 10] . ' belas';
        }
        foreach ([1000000000 => 'bilion', 1000000 => 'juta', 1000 => 'ribu', 100 => 'ratus', 10 => 'puluh'] as $base => $word) {
            if ($number >= $base) {
                $major = intdiv($number, $base);
                $rest = $number % $base;
                $prefix = $major === 1 && in_array($base, [100, 1000], true)
                    ? 'se' . $word : self::malayNumber($major) . ' ' . $word;
                return $prefix . ($rest ? ' ' . self::malayNumber($rest) : '');
            }
        }
        throw new \LogicException('Cannot convert amount to words.');
    }
}

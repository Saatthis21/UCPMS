<?php

namespace Tests\Unit;

use App\Services\LocalOrderDocument;
use PHPUnit\Framework\TestCase;

class LocalOrderDocumentTest extends TestCase
{
    public function test_amount_in_words_includes_sen_and_handles_boundaries(): void
    {
        $this->assertSame('Sifar ringgit sahaja', LocalOrderDocument::amountWords(0));
        $this->assertSame('Sebelas ringgit dan lima sen sahaja', LocalOrderDocument::amountWords(1105));
        $this->assertSame('Seribu seratus satu ringgit sahaja', LocalOrderDocument::amountWords(110100));
        $this->assertSame('Lima puluh ribu ringgit sahaja', LocalOrderDocument::amountWords(5000000));
        $this->assertSame('Lima belas ribu ringgit dan lima puluh sen sahaja', LocalOrderDocument::amountWords(1500050));
    }

    public function test_new_and_existing_pdf_storage_paths_are_supported(): void
    {
        $this->assertSame('local', LocalOrderDocument::disk('local_orders/lower_value/LO-2026-01.draft.pdf'));
        $this->assertSame('local', LocalOrderDocument::disk('local_orders/higher_value/LO-2026-01.approved.pdf'));
        $this->assertSame('public', LocalOrderDocument::disk('local_orders/LO-2026-01.pdf'));
        $this->assertSame('public', LocalOrderDocument::disk(null));
        $this->assertSame('public', LocalOrderDocument::disk('local_orders/lower_value/../bad.pdf'));
    }
}

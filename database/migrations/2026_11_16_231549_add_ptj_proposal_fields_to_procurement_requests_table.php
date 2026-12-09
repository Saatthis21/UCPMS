
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add PTJ quotation proposal fields.
     *
     * PTJ selects a proposed quotation before
     * submitting the request for verification.
     *
     * Existing approved quotation information
     * remains unchanged.
     */
    public function up(): void
    {
        Schema::table('procurement_requests', function (Blueprint $table) {

            // The vendor quotation proposed by PTJ.
            $table->foreignId('proposed_quotation_id')
                ->nullable()
                ->after('selected_quotation_id')
                ->constrained(
                    'vendor_quotations',
                    'quotation_id'
                )
                ->nullOnDelete();

            // PTJ explanation for selecting the vendor.
            $table->text('selection_justification')
                ->nullable()
                ->after('proposed_quotation_id');

        });
    }

    /**
     * Roll back the new fields without modifying
     * the existing procurement request columns.
     */
    public function down(): void
    {
        Schema::table('procurement_requests', function (Blueprint $table) {

            $table->dropConstrainedForeignId(
                'proposed_quotation_id'
            );

            $table->dropColumn(
                'selection_justification'
            );

        });
    }
};

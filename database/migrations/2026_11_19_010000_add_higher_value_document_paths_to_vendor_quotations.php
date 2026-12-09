<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vendor_quotations', function (Blueprint $table) {
            // Optional for historical and lower-value quotations.
            // Higher-value upload requirements are enforced at submission time.
            $table->string('ssm_certificate_path', 255)
                ->nullable()
                ->after('quotation_file_path');

            $table->string('mof_certificate_path', 255)
                ->nullable()
                ->after('ssm_certificate_path');

            $table->string('bank_statement_path', 255)
                ->nullable()
                ->after('mof_certificate_path');
        });
    }

    public function down(): void
    {
        Schema::table('vendor_quotations', function (Blueprint $table) {
            $table->dropColumn([
                'ssm_certificate_path',
                'mof_certificate_path',
                'bank_statement_path',
            ]);
        });
    }
};

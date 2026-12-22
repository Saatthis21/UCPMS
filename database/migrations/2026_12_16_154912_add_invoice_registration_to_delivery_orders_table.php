<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('delivery_orders', function (Blueprint $table) {

            $table->string('invoice_reference', 100)
                ->nullable()
                ->after('invoice_pdf_path');

            $table->string('ir_number', 40)
                ->nullable()
                ->unique()
                ->after('invoice_reference');

        });
    }

    public function down(): void
    {
        Schema::table('delivery_orders', function (Blueprint $table) {

            $table->dropUnique(['ir_number']);

            $table->dropColumn([
                'invoice_reference',
                'ir_number',
            ]);

        });
    }
};
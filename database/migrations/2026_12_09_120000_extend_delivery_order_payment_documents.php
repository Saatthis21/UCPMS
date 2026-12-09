<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('delivery_orders', function (Blueprint $table) {
            $table->json('voucher_details')->nullable();
            $table->string('voucher_file_path')->nullable();
            $table->string('payment_evidence_path')->nullable();
            $table->dateTime('paid_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('delivery_orders', function (Blueprint $table) {
            $table->dropColumn(['voucher_details', 'voucher_file_path', 'payment_evidence_path', 'paid_at']);
        });
    }
};

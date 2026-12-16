<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('delivery_orders', function (Blueprint $table) {
            // NULL on historical rows; pending historical rows must be reviewed.
            $table->string('invoice_verification_status', 20)->nullable();
            $table->foreignId('invoice_verified_by')->nullable()->constrained('users', 'user_id');
            $table->dateTime('invoice_verified_at')->nullable();
            $table->text('invoice_return_reason')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('delivery_orders', function (Blueprint $table) {
            $table->dropForeign(['invoice_verified_by']);
            $table->dropColumn(['invoice_verification_status', 'invoice_verified_by',
                'invoice_verified_at', 'invoice_return_reason']);
        });
    }
};

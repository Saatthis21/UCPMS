<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('finance_permission', 20)->nullable();
        });
        Schema::table('delivery_orders', function (Blueprint $table) {
            $table->foreignId('voucher_approved_by')->nullable()->constrained('users', 'user_id');
            $table->dateTime('voucher_approved_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('delivery_orders', function (Blueprint $table) {
            $table->dropForeign(['voucher_approved_by']);
            $table->dropColumn(['voucher_approved_by', 'voucher_approved_at']);
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('finance_permission');
        });
    }
};

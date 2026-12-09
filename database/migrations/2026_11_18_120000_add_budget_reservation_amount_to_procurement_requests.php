<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('procurement_requests', function (Blueprint $table) {
            $table->decimal('budget_reservation_amount', 15, 2)
                ->default(0);
        });

        // Backfill existing reservations WITHOUT changing ptj_budgets.
        // Old submissions/returns hold the estimate, while old KJ-approved
        // requests hold the approved quotation amount.
        DB::table('procurement_requests')
            ->whereIn('request_status', [
                'Pending_Verifier',
                'Pending_KJ',
                'Pending_Edit',
            ])
            ->update(['budget_reservation_amount' => DB::raw('estimated_amount')]);

        DB::table('procurement_requests')
            ->where('request_status', 'Approved_KJ')
            ->update([
                'budget_reservation_amount' =>
                    DB::raw('COALESCE(approved_amount, estimated_amount)'),
            ]);
    }

    public function down(): void
    {
        Schema::table('procurement_requests', function (Blueprint $table) {
            $table->dropColumn('budget_reservation_amount');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Reviewed against the 2026-11-19 SQL backup:
     * users.role and procurement_requests.request_status are MySQL ENUMs.
     * This additive migration preserves every existing option and all data.
     * It is NOT run automatically by the JKSH B patch.
     */
    public function up(): void
    {
        $this->appendEnum('users', 'role', 'urus_setia', "NOT NULL");
        $statuses = [
            'Pending_JKSH_Verification',
            'Pending_JKSH_Correction',
            'Approved_JKSH',
            'Rejected_JKSH',
            'Deferred_JKSH',
        ];
        foreach ($statuses as $status) {
            $this->appendEnum(
                'procurement_requests',
                'request_status',
                $status,
                "NOT NULL DEFAULT 'Draft'"
            );
        }

        Schema::create('jksh_b_decisions', function (Blueprint $table) {
            $table->id('jksh_b_decision_id');
            $table->unsignedBigInteger('procurement_request_id')->unique();
            $table->unsignedBigInteger('recorded_by_user_id');
            $table->unsignedBigInteger('selected_quotation_id')->nullable();
            $table->string('decision_reference', 100);
            $table->date('decision_date');
            $table->string('committee_decision', 20); // Approved / Rejected / Deferred
            $table->text('decision_remarks');
            $table->string('supporting_pdf_path', 255);
            $table->string('verification_status', 20)->default('Pending');
            $table->unsignedBigInteger('verified_by_user_id')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->text('verification_remarks')->nullable();
            $table->timestamps();

            $table->foreign('procurement_request_id')
                ->references('procurement_request_id')->on('procurement_requests');
            $table->foreign('recorded_by_user_id')
                ->references('user_id')->on('users');
            $table->foreign('verified_by_user_id')
                ->references('user_id')->on('users');
            $table->foreign('selected_quotation_id')
                ->references('quotation_id')->on('vendor_quotations');
        });
    }

    public function down(): void
    {
        // Intentionally retain enum options on rollback: removing values
        // would break existing historical request/user records.
        Schema::dropIfExists('jksh_b_decisions');
    }

    private function appendEnum(string $table, string $column, string $value, string $suffix): void
    {
        $definition = DB::selectOne(
            "SHOW COLUMNS FROM `{$table}` LIKE '{$column}'"
        );
        if (!$definition || !str_starts_with($definition->Type, 'enum(')) {
            throw new RuntimeException("Expected MySQL ENUM {$table}.{$column}.");
        }

        if (str_contains($definition->Type, "'" . $value . "'")) {
            return;
        }

        // The appended value is a source-controlled constant, never user input.
        $newType = substr($definition->Type, 0, -1) . ",'{$value}')";
        DB::statement("ALTER TABLE `{$table}` MODIFY COLUMN `{$column}` {$newType} {$suffix}");
    }
};

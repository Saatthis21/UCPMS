
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $column = DB::selectOne(
            "SHOW COLUMNS FROM `procurement_requests`
             LIKE 'request_status'"
        );

        if (!$column || !str_starts_with($column->Type, 'enum(')) {
            throw new RuntimeException(
                'The request_status column is not an ENUM.'
            );
        }

        // Preserve all existing status values.
        $currentType = $column->Type;

        if (str_contains($currentType, "'Pending_Verifier'")) {
            return;
        }

        $newType = substr($currentType, 0, -1)
            . ",'Pending_Verifier')";

        DB::statement(
            "ALTER TABLE `procurement_requests`
             MODIFY COLUMN `request_status`
             {$newType}
             NOT NULL DEFAULT 'Draft'"
        );
    }

    public function down(): void
    {
        if (
            DB::table('procurement_requests')
                ->where('request_status', 'Pending_Verifier')
                ->exists()
        ) {
            throw new RuntimeException(
                'Cannot roll back while requests are Pending_Verifier.'
            );
        }

        $column = DB::selectOne(
            "SHOW COLUMNS FROM `procurement_requests`
             LIKE 'request_status'"
        );

        if (!$column) {
            return;
        }

        $previousType = str_replace(
            ",'Pending_Verifier'",
            '',
            $column->Type
        );

        if ($previousType === $column->Type) {
            return;
        }

        DB::statement(
            "ALTER TABLE `procurement_requests`
             MODIFY COLUMN `request_status`
             {$previousType}
             NOT NULL DEFAULT 'Draft'"
        );
    }
};

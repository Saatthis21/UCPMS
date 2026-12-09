
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        /*
        |--------------------------------------------------------------------------
        | Retrieve Existing Request Status ENUM
        |--------------------------------------------------------------------------
        */

        $column = DB::selectOne(
            "SHOW COLUMNS FROM `procurement_requests`
             WHERE Field = 'request_status'"
        );

        if (
            !$column ||
            !str_starts_with($column->Type, 'enum(')
        ) {
            throw new RuntimeException(
                'The request_status column must be a MySQL ENUM.'
            );
        }

        $currentType = $column->Type;

        /*
        |--------------------------------------------------------------------------
        | Prevent Duplicate Status
        |--------------------------------------------------------------------------
        */

        if (
            str_contains(
                $currentType,
                "'Pending_Verifier_Edit'"
            )
        ) {
            return;
        }

        /*
        |--------------------------------------------------------------------------
        | Add Status Without Removing Existing Values
        |--------------------------------------------------------------------------
        */

        $newType = substr($currentType, 0, -1)
            . ",'Pending_Verifier_Edit')";

        DB::statement(
            "ALTER TABLE `procurement_requests`
             MODIFY COLUMN `request_status`
             {$newType}
             NOT NULL DEFAULT 'Draft'"
        );
    }

    public function down(): void
    {
        /*
        |--------------------------------------------------------------------------
        | Prevent Unsafe Rollback
        |--------------------------------------------------------------------------
        */

        $hasRequests = DB::table('procurement_requests')
            ->where(
                'request_status',
                'Pending_Verifier_Edit'
            )
            ->exists();

        if ($hasRequests) {
            throw new RuntimeException(
                'Cannot remove Pending_Verifier_Edit while requests are using this status.'
            );
        }

        $column = DB::selectOne(
            "SHOW COLUMNS FROM `procurement_requests`
             WHERE Field = 'request_status'"
        );

        if (!$column) {
            return;
        }

        $previousType = str_replace(
            ",'Pending_Verifier_Edit'",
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

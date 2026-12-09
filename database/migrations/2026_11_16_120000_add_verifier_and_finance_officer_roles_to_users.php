
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Add the Verifier and Finance Officer roles.
     */
    public function up(): void
    {
        // SQLite is used for automated testing.
        // Laravel maps enums to text-compatible columns there.
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        DB::statement("
            ALTER TABLE `users`
            MODIFY COLUMN `role`
            ENUM(
                'ptj',
                'kj',
                'bendahari',
                'admin',
                'verifier',
                'finance_officer'
            ) NOT NULL
        ");
    }

    /**
     * Restore the previous roles if rollback is needed.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        $newRoleUsers = DB::table('users')
            ->whereIn('role', ['verifier', 'finance_officer'])
            ->exists();

        if ($newRoleUsers) {
            throw new RuntimeException(
                'Cannot rollback: Verifier or Finance Officer accounts still exist.'
            );
        }

        DB::statement("
            ALTER TABLE `users`
            MODIFY COLUMN `role`
            ENUM(
                'ptj',
                'kj',
                'bendahari',
                'admin'
            ) NOT NULL
        ");
    }
};

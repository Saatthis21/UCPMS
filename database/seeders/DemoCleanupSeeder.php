<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoCleanupSeeder extends Seeder
{
    public function run(): void
    {
        // This intentionally operates on ALL procurement transactions.
        // Run only on a dedicated demo database after verifying every record.
        if (!$this->command) {
            throw new \RuntimeException('Interactive confirmation is required.');
        }

        $requests = DB::table('procurement_requests')
            ->orderBy('procurement_request_id')
            ->get(['procurement_request_id', 'request_title', 'request_status']);

        $this->command->table(
            ['Request ID', 'Title', 'Status'],
            $requests->map(fn ($r) => [
                $r->procurement_request_id, $r->request_title, $r->request_status
            ])->all()
        );

        $tables = [
            'local_order_items', 'delivery_orders', 'local_orders',
            'jksh_b_decisions', 'approvals', 'ai_recommendations',
            'vendor_quotations', 'request_items', 'procurement_requests',
        ];

        foreach ($tables as $table) {
            $this->command->line($table . ': ' . DB::table($table)->count());
        }

        $this->command->warn('This deletes ALL listed procurement transactions and resets ALL budget used/reserved balances.');
        $this->command->warn('It keeps users, signatures and audit logs, but detaches audit logs from deleted requests.');
        $this->command->warn('It removes known original demo vendors and unassigned original demo departments only.');
        $this->command->warn('Back up the database first, stop web activity and pause the worker after completing pending jobs.');

        if (!$this->command->confirm('Are ALL listed requests and ALL budget balances disposable demonstration data, and is a backup ready?', false)) {
            $this->command->info('Cancelled. No data changed.');
            return;
        }

        if (DB::table('jobs')->exists() ||
            DB::table('ai_recommendations')->whereIn('api_status', ['Pending', 'Processing'])->exists()) {
            throw new \RuntimeException('Queued or active AI jobs found. Complete them and stop the worker before cleanup.');
        }

        DB::transaction(function () use ($tables, $requests) {
            // Refuse to continue if the request set changed after the preview.
            $current = DB::table('procurement_requests')
                ->orderBy('procurement_request_id')
                ->lockForUpdate()
                ->get(['procurement_request_id', 'request_title', 'request_status']);

            if ($current->toJson() !== $requests->toJson()) {
                throw new \RuntimeException('Requests changed after preview. Retry with the application idle.');
            }

            // Preserve audit descriptions and the original request reference.
            DB::table('audit_logs')->whereNotNull('procurement_request_id')
                ->update([
                    'description' => DB::raw("CONCAT(COALESCE(description, ''), ' [Archived demo request ID: ', procurement_request_id, ']')")
                ]);
            DB::table('audit_logs')->whereNotNull('procurement_request_id')
                ->update(['procurement_request_id' => null]);

            // Break the two nullable quotation links before deleting quotations.
            DB::table('procurement_requests')->update([
                'selected_quotation_id' => null,
                'proposed_quotation_id' => null,
            ]);

            foreach ($tables as $table) {
                DB::table($table)->delete();
            }

            // All requests were deleted, so old demo commitments are removed.
            // Never change the year or the allocated amount here.
            DB::table('ptj_budgets')->update([
                'used_amount' => 0,
                'reserved_amount' => 0,
                'updated_at' => now(),
            ]);

            // Remove only the known original five seeded vendors.
            DB::table('vendors')->whereIn('ssm_number', [
                '202601000001', '202601000002', '202601000003',
                '202601000004', '202601000005',
            ])->delete();

            // Reset only the six known fictional vendors (old or revised identifiers).
            $demoVendors = [
                '001' => 'Nexus IT Supplies',
                '002' => 'Meridian Computing',
                '003' => 'Summit Digital',
                '004' => 'Premier Office Supplies',
                '005' => 'Horizon Engineering Supplies',
                '006' => 'Apex Technology Solutions',
            ];

            foreach ($demoVendors as $number => $name) {
                $number = (string) $number;
                DB::table('vendors')
                    ->whereIn('company_name', [$name, 'Demo ' . $name])
                    ->whereIn('ssm_number', [
                        'DEMO-SSM-' . $number,
                        str_pad($number, 12, '0', STR_PAD_LEFT),
                    ])
                    ->whereIn('vendor_code', [
                        'DEMO-V' . $number,
                        'V' . str_pad($number, 6, '0', STR_PAD_LEFT),
                    ])
                    ->update(['vendor_rating' => 0, 'updated_at' => now()]);
            }

            // Do not silently reassign registered users to unrelated departments.
            $placeholders = DB::table('ptj_departments')->whereIn('department_code', [
                'PTJ002', 'PTJ003', 'PTJ004', 'PTJ005',
            ])->get();

            foreach ($placeholders as $department) {
                if (DB::table('users')->where('ptj_id', $department->ptj_id)->exists()) {
                    $this->command->warn("Retained {$department->department_code}: linked users exist.");
                    continue;
                }
                DB::table('ptj_budgets')->where('ptj_id', $department->ptj_id)->delete();
                DB::table('ptj_departments')->where('ptj_id', $department->ptj_id)->delete();
            }
        });

        $this->command->info('Demo cleanup committed. User accounts and signatures were not changed.');
        $this->command->info('Stored PDF files were not deleted. Run the three updated seeders individually.');
    }
}

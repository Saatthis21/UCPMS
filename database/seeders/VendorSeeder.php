<?php

namespace Database\Seeders;

use App\Models\Vendor;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class VendorSeeder extends Seeder
{
    public function run(): void
    {
        // Fictional academic suppliers; numeric identifiers are dummy values.
        DB::transaction(function () {
            $this->seedVendor([
                'company_name' => 'Nexus IT Supplies',
                'vendor_code' => 'V000001',
                'vendor_address' => 'Lot A01, Demo Technology Park',
                'ssm_number' => '000000000001',
                'mof_number' => 'MOF-000001',
                'bank_account' => '0000000001',
                'vendor_rating' => 0.00,
            ]);

            $this->seedVendor([
                'company_name' => 'Meridian Computing',
                'vendor_code' => 'V000002',
                'vendor_address' => 'Lot B02, Demo Technology Park',
                'ssm_number' => '000000000002',
                'mof_number' => 'MOF-000002',
                'bank_account' => '0000000002',
                'vendor_rating' => 0.00,
            ]);

            $this->seedVendor([
                'company_name' => 'Summit Digital',
                'vendor_code' => 'V000003',
                'vendor_address' => 'Lot C03, Demo Technology Park',
                'ssm_number' => '000000000003',
                'mof_number' => 'MOF-000003',
                'bank_account' => '0000000003',
                'vendor_rating' => 0.00,
            ]);

            $this->seedVendor([
                'company_name' => 'Premier Office Supplies',
                'vendor_code' => 'V000004',
                'vendor_address' => 'Lot D04, Demo Technology Park',
                'ssm_number' => '000000000004',
                'mof_number' => 'MOF-000004',
                'bank_account' => '0000000004',
                'vendor_rating' => 0.00,
            ]);

            $this->seedVendor([
                'company_name' => 'Horizon Engineering Supplies',
                'vendor_code' => 'V000005',
                'vendor_address' => 'Lot E05, Demo Technology Park',
                'ssm_number' => '000000000005',
                'mof_number' => 'MOF-000005',
                'bank_account' => '0000000005',
                'vendor_rating' => 0.00,
            ]);

            $this->seedVendor([
                'company_name' => 'Apex Technology Solutions',
                'vendor_code' => 'V000006',
                'vendor_address' => 'Lot F06, Demo Technology Park',
                'ssm_number' => '000000000006',
                'mof_number' => 'MOF-000006',
                'bank_account' => '0000000006',
                'vendor_rating' => 0.00,
            ]);

        });
    }

    private function seedVendor(array $data): void
    {
        // Also recognise earlier versions of the same sample vendor.
        $number = substr($data['vendor_code'], -3);
        $oldSsm = 'DEMO-SSM-' . $number;
        $oldCode = 'DEMO-V' . $number;
        $matches = Vendor::whereIn('ssm_number', [$data['ssm_number'], $oldSsm])
            ->lockForUpdate()
            ->get();

        if ($matches->count() > 1) {
            throw new \RuntimeException('Duplicate sample vendors: ' . $data['company_name']);
        }

        $vendor = $matches->first() ?? new Vendor();

        if ($vendor->exists) {
            if (!in_array($vendor->company_name, [
                $data['company_name'], 'Demo ' . $data['company_name']
            ], true) || !in_array($vendor->vendor_code, [
                $data['vendor_code'], $oldCode
            ], true)) {
                throw new \RuntimeException('Vendor identity conflict: ' . $data['company_name']);
            }

            // Do not reset an existing supplier's rating.
            unset($data['vendor_rating']);
        }

        $vendor->fill($data);

        // Do not change master details on an existing procurement transaction.
        if ($vendor->exists && $vendor->isDirty() && $vendor->quotations()->exists()) {
            throw new \RuntimeException('Linked quotations exist for ' . $data['company_name'] . '. Review or clean demo transactions first.');
        }

        $vendor->save();
    }
}

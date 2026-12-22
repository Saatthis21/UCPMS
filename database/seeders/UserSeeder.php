<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        if (User::where('staff_id', 'ADM001')->exists()) {
            $this->command->info('Administrator account already exists.');
            return;
        }

        $password = config('ucpms.admin_password');

        if (!$password) {
            throw new \RuntimeException(
                'UCPMS_ADMIN_PASSWORD is not configured.'
            );
        }

        User::create([
            'staff_id' => 'ADM001',
            'ptj_id' => null,
            'user_name' => 'System Administrator',
            'email' => 'admin@ucpms.test',
            'user_phone_number' => '0120000001',
            'role' => 'admin',
            'password' => Hash::make($password),
            'is_active' => true,
        ]);

        $this->command->info(
            'UCPMS administrator account created successfully.'
        );
    }
}
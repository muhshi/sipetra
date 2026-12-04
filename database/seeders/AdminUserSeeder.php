<?php

namespace Database\Seeders;

use App\Enums\IdentityType;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (app()->environment(['local', 'testing'])) {
            $admin = User::firstOrCreate(
                ['email' => 'admin@gmail.com'],
                [
                    'name' => 'Viewer Admin',
                    'password' => bcrypt('admin'),
                    'identity_type' => IdentityType::Admin,
                    'is_active' => true,
                ]
            );

            $admin->syncRoles(['viewer']);
        } else {
            $legacyAdmin = User::where('email', 'admin@gmail.com')->first();

            if ($legacyAdmin) {
                $legacyAdmin->syncRoles(['viewer']);
            }
        }

        foreach (['abdul.muhshi@bps.go.id', 'muammal.adib@bps.go.id'] as $superAdminEmail) {
            $user = User::where('email', $superAdminEmail)->first();

            if ($user) {
                $user->assignRole('super_admin');
            }
        }
    }
}

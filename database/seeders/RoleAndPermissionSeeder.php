<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleAndPermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Daftar Role
        $roles = [
            'super_admin',
            'viewer',
            'kepala',
            'ketua_tim',
            'operator',
            'pegawai',
            'mitra',
        ];

        foreach ($roles as $roleName) {
            Role::firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
            ]);
        }

        $viewer = Role::findByName('viewer', 'web');
        $viewPermissions = Permission::query()
            ->where('guard_name', 'web')
            ->pluck('name')
            ->filter(fn (string $name): bool => str_starts_with($name, 'View:')
                || str_starts_with($name, 'ViewAny:')
                || str_starts_with($name, 'view_'))
            ->values();
        $viewer->syncPermissions($viewPermissions);

        // Contoh: Memberikan akses dasar ke operator
        $operator = Role::findByName('operator');
        $operator->syncPermissions([
            // Tambahkan permission jika diperlukan
        ]);
    }
}

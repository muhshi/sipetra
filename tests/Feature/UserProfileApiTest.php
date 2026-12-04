<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;

uses(RefreshDatabase::class);

it('returns the aggregated user profile payload from /api/user based on scopes', function () {
    $user = User::factory()->pegawai()->create([
        'name' => 'Pegawai Demo',
        'email' => 'pegawai@example.com',
        'nip' => '340012345',
        'nip_baru' => '199001012015031001',
        'nik' => '3321010101900001',
        'jabatan' => 'Statistisi Ahli Pertama',
        'unit_kerja' => 'BPS Demak',
        'golongan' => 'III/b',
        'jenis_kelamin' => 'LK',
        'tempat_lahir' => 'Demak',
        'tanggal_lahir' => '1990-01-01',
        'pendidikan' => 'S1 Statistika',
        'phone' => '081234567890',
        'alamat' => 'Jl. Sultan Fatah No. 10',
        'is_active' => true,
    ]);

    $user->employeeProfile()->create([
        'status_pegawai' => 'PNS',
        'agama' => 'Islam',
        'mk_tahun' => 10,
        'mk_bulan' => 2,
    ]);

    Passport::actingAs($user, ['profile:read', 'identity_pegawai:read', 'employee:read', 'roles:read', 'contact:read']);

    $this->getJson('/api/user')
        ->assertSuccessful()
        ->assertJson([
            'id' => $user->id,
            'name' => 'Pegawai Demo',
            'email' => 'pegawai@example.com',
            'identity_type' => 'pegawai',
            'is_active' => true,
            'nip' => '340012345',
            'nip_baru' => '199001012015031001',
            'nik' => '3321010101900001',
            'phone_number' => '081234567890',
            'address' => 'Jl. Sultan Fatah No. 10',
            'jenis_kelamin' => 'LK',
            'tempat_lahir' => 'Demak',
            'tanggal_lahir' => '1990-01-01',
            'pendidikan' => 'S1 Statistika',
            'employee' => [
                'jabatan' => 'Statistisi Ahli Pertama',
                'unit_kerja' => 'BPS Demak',
                'golongan' => 'III/b',
                'status_pegawai' => 'PNS',
                'agama' => 'Islam',
            ],
            'system_roles' => [],
        ]);
});

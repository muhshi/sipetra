<?php

use App\Enums\IdentityType;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Role;

use function Pest\Livewire\livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
    Gate::before(fn () => true);

    $this->admin = User::factory()->create(['identity_type' => IdentityType::Admin]);
    $this->admin->assignRole('super_admin');
    $this->actingAs($this->admin);
});

test('admin can view and edit complete pegawai profile including nip_baru, nik, and employeeProfile details', function () {
    $pegawai = User::factory()->pegawai()->create([
        'name' => 'Pegawai Uji',
        'nip' => '340012345',
        'nip_baru' => '199001012015031001',
        'nik' => '3321010101900001',
        'jenis_kelamin' => 'LK',
        'jabatan' => 'Statistisi Pertama',
        'golongan' => 'III/b',
    ]);

    $pegawai->employeeProfile()->create([
        'status_pegawai' => 'PNS',
        'kd_gol' => '32',
        'kd_jab' => 'ST01',
        'agama' => 'Islam',
        'mk_tahun' => 8,
        'mk_bulan' => 4,
        'no_ijazah' => 'IJZ-123',
        'tgl_ijazah' => '2014-07-15',
    ]);

    livewire(EditUser::class, ['record' => $pegawai->getRouteKey()])
        ->assertFormFieldVisible('nip')
        ->assertFormFieldVisible('nip_baru')
        ->assertFormFieldVisible('nik')
        ->assertFormSet([
            'nip' => '340012345',
            'nip_baru' => '199001012015031001',
            'nik' => '3321010101900001',
            'jenis_kelamin' => 'L',
            'employeeProfile.kd_gol' => '32',
            'employeeProfile.no_ijazah' => 'IJZ-123',
        ])
        ->fillForm([
            'nip_baru' => '199001012015031099',
            'nik' => '3321010101900099',
            'jenis_kelamin' => 'P',
            'golongan' => 'III/c',
            'employeeProfile.kd_gol' => '33',
            'employeeProfile.no_ijazah' => null,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $pegawai->refresh()->load('employeeProfile');

    expect($pegawai->nip_baru)->toBe('199001012015031099')
        ->and($pegawai->nik)->toBe('3321010101900099')
        ->and($pegawai->jenis_kelamin)->toBe('P')
        ->and($pegawai->golongan)->toBe('III/c')
        ->and($pegawai->employeeProfile?->kd_gol)->toBe('33')
        ->and($pegawai->employeeProfile?->no_ijazah)->toBeNull();
});

test('admin can view and edit mitra contract fields in EditUser', function () {
    $mitra = User::factory()->mitra()->create([
        'name' => 'Mitra Uji',
        'phone' => '081234567890',
        'sobat_id' => '332199998888',
        'nik' => '3321020202950002',
        'period' => '2026',
    ]);

    livewire(EditUser::class, ['record' => $mitra->getRouteKey()])
        ->assertFormFieldVisible('sobat_id')
        ->assertFormFieldVisible('nik')
        ->assertFormFieldVisible('period')
        ->fillForm([
            'period' => '2027',
            'contract_start' => '2027-01-01',
            'contract_end' => '2027-12-31',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $mitra->refresh();

    expect($mitra->period)->toBe('2027')
        ->and($mitra->contract_start?->format('Y-m-d'))->toBe('2027-01-01')
        ->and($mitra->contract_end?->format('Y-m-d'))->toBe('2027-12-31');
});

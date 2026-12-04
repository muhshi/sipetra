<?php

use App\Livewire\Account\UserProfileModal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

use function Pest\Livewire\livewire;

uses(RefreshDatabase::class);

test('authenticated user can change password with valid current password', function () {
    $user = User::factory()->create([
        'password' => bcrypt('old-password-123'),
    ]);

    $this->actingAs($user);

    livewire(UserProfileModal::class)
        ->set('current_password', 'old-password-123')
        ->set('new_password', 'new-secret-456')
        ->set('new_password_confirmation', 'new-secret-456')
        ->call('updatePassword')
        ->assertHasNoErrors()
        ->assertSet('passwordSuccessMessage', 'Password berhasil diperbarui.');

    expect(Hash::check('new-secret-456', $user->fresh()->password))->toBeTrue();
});

test('password change fails if current password is incorrect', function () {
    $user = User::factory()->create([
        'password' => bcrypt('correct-password'),
    ]);

    $this->actingAs($user);

    livewire(UserProfileModal::class)
        ->set('current_password', 'wrong-password')
        ->set('new_password', 'new-secret-456')
        ->set('new_password_confirmation', 'new-secret-456')
        ->call('updatePassword')
        ->assertHasErrors(['current_password']);

    expect(Hash::check('correct-password', $user->fresh()->password))->toBeTrue();
});

test('user can view and revoke their own active sessions', function () {
    $user = User::factory()->create();
    $sessionId1 = Str::random(40);
    $sessionId2 = Str::random(40);

    DB::table('sessions')->insert([
        [
            'id' => $sessionId1,
            'user_id' => $user->id,
            'ip_address' => '10.0.0.1',
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
            'payload' => 'payload1',
            'last_activity' => time() - 100,
        ],
        [
            'id' => $sessionId2,
            'user_id' => $user->id,
            'ip_address' => '10.0.0.2',
            'user_agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 16_0 like Mac OS X)',
            'payload' => 'payload2',
            'last_activity' => time() - 50,
        ],
    ]);

    // Insert session for another user to verify isolation
    $otherUser = User::factory()->create();
    $otherSessionId = Str::random(40);
    DB::table('sessions')->insert([
        'id' => $otherSessionId,
        'user_id' => $otherUser->id,
        'ip_address' => '192.168.1.1',
        'user_agent' => 'Mozilla/5.0 (Linux; Android 13)',
        'payload' => 'payload3',
        'last_activity' => time(),
    ]);

    $this->actingAs($user);

    livewire(UserProfileModal::class)
        ->call('revokeSession', $sessionId1)
        ->assertHasNoErrors();

    // Session 1 revoked
    expect(DB::table('sessions')->where('id', $sessionId1)->count())->toBe(0);
    // Session 2 still exists
    expect(DB::table('sessions')->where('id', $sessionId2)->count())->toBe(1);
    // Other user's session remains untouched
    expect(DB::table('sessions')->where('id', $otherSessionId)->count())->toBe(1);
});

test('user cannot revoke sessions belonging to another user', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $otherSessionId = Str::random(40);

    DB::table('sessions')->insert([
        'id' => $otherSessionId,
        'user_id' => $otherUser->id,
        'ip_address' => '192.168.1.1',
        'user_agent' => 'Mozilla/5.0',
        'payload' => 'payload',
        'last_activity' => time(),
    ]);

    $this->actingAs($user);

    livewire(UserProfileModal::class)
        ->call('revokeSession', $otherSessionId);

    // Other user's session must not be deleted
    expect(DB::table('sessions')->where('id', $otherSessionId)->count())->toBe(1);
});

test('user can revoke all other active sessions', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $currentSessionId = session()->getId();
    $otherSessionId = 'other-session-id-12345678901234567890';

    DB::table('sessions')->insert([
        [
            'id' => $currentSessionId,
            'user_id' => $user->id,
            'ip_address' => '10.0.0.1',
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0)',
            'payload' => 'current',
            'last_activity' => time(),
        ],
        [
            'id' => $otherSessionId,
            'user_id' => $user->id,
            'ip_address' => '10.0.0.2',
            'user_agent' => 'Mozilla/5.0 (Android)',
            'payload' => 'other',
            'last_activity' => time() - 300,
        ],
    ]);

    livewire(UserProfileModal::class)
        ->call('revokeOtherSessions')
        ->assertHasNoErrors();

    expect(DB::table('sessions')->where('id', $otherSessionId)->count())->toBe(0);
});

test('pegawai profile displays nip and jabatan but hides sobat id', function () {
    $pegawai = User::factory()->create([
        'identity_type' => 'pegawai',
        'nip' => '1987654321',
        'nip_baru' => '198765432100000001',
        'jabatan' => 'Pranata Komputer Ahli Muda',
        'unit_kerja' => 'IPDS BPS Demak',
        'sobat_id' => 'SOBAT-HIDDEN-99',
    ]);

    $this->actingAs($pegawai);

    livewire(UserProfileModal::class)
        ->call('openModal', 'profile')
        ->assertSee('198765432100000001')
        ->assertSee('Pranata Komputer Ahli Muda')
        ->assertSee('IPDS BPS Demak')
        ->assertDontSee('SOBAT-HIDDEN-99');
});

test('mitra profile displays sobat id but hides nip and jabatan and satker', function () {
    $mitra = User::factory()->create([
        'identity_type' => 'mitra',
        'sobat_id' => 'SOBAT-3321-007',
        'nip' => 'NIP-HIDDEN-123',
        'nip_baru' => 'NIP-BARU-HIDDEN-456',
        'jabatan' => 'Jabatan Hidden',
        'unit_kerja' => 'Satker Hidden',
    ]);

    $this->actingAs($mitra);

    livewire(UserProfileModal::class)
        ->call('openModal', 'profile')
        ->assertSee('SOBAT-3321-007')
        ->assertDontSee('NIP-HIDDEN-123')
        ->assertDontSee('NIP-BARU-HIDDEN-456')
        ->assertDontSee('Jabatan Hidden')
        ->assertDontSee('Satker Hidden');
});

test('account and profile routes redirect authenticated users to portal with open_profile parameter', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/account')
        ->assertRedirect('/?open_profile=1');

    $this->actingAs($user)
        ->get('/profile')
        ->assertRedirect('/?open_profile=1');
});

test('user can edit their contact and bank profile details via user profile modal', function () {
    $user = User::factory()->create([
        'phone' => '0811111111',
        'alamat' => 'Alamat Lama',
        'nama_bank' => null,
        'nomor_rekening' => null,
        'nama_pemilik_rekening' => null,
    ]);

    $this->actingAs($user);

    livewire(UserProfileModal::class)
        ->call('openModal', 'profile')
        ->call('startEditingProfile')
        ->assertSet('isEditingProfile', true)
        ->assertSet('phone', '0811111111')
        ->set('phone', '081234567890')
        ->set('alamat', 'Jl. Sultan Fatah No. 10 Demak')
        ->set('nama_bank', '(002) BANK BRI')
        ->set('nomor_rekening', '1234567890')
        ->set('nama_pemilik_rekening', 'Nama Rekening Pengguna')
        ->call('saveProfile')
        ->assertHasNoErrors()
        ->assertSet('isEditingProfile', false)
        ->assertSet('profileSuccessMessage', 'Data profil berhasil diperbarui.');

    $user->refresh();
    expect($user->phone)->toBe('081234567890')
        ->and($user->alamat)->toBe('Jl. Sultan Fatah No. 10 Demak')
        ->and($user->nama_bank)->toBe('(002) BANK BRI')
        ->and($user->nomor_rekening)->toBe('1234567890')
        ->and($user->nama_pemilik_rekening)->toBe('Nama Rekening Pengguna');
});

test('pegawai view mode in user profile modal displays golongan, jenis kelamin, nik, and employeeProfile details', function () {
    $pegawai = User::factory()->pegawai()->create([
        'identity_type' => 'pegawai',
        'golongan' => 'III/c',
        'jenis_kelamin' => 'LK',
        'nik' => '3321010101900001',
    ]);
    $pegawai->employeeProfile()->create([
        'status_pegawai' => 'PNS',
        'agama' => 'Islam',
        'mk_tahun' => 11,
        'mk_bulan' => 5,
        'tmt_cpns' => '2015-03-01',
    ]);

    $this->actingAs($pegawai);

    livewire(UserProfileModal::class)
        ->call('openModal', 'profile')
        ->assertSee('III/c')
        ->assertSee('Laki-laki')
        ->assertSee('3321010101900001')
        ->assertSee('PNS')
        ->assertSee('11 Tahun 5 Bulan')
        ->assertSee('Islam');
});

test('user can update jenis kelamin, nik, biodata, and avatar via user profile modal', function () {
    \Illuminate\Support\Facades\Storage::fake('public');

    $user = User::factory()->create([
        'jenis_kelamin' => null,
        'nik' => null,
    ]);

    $this->actingAs($user);

    $file = \Illuminate\Http\UploadedFile::fake()->image('avatar.jpg', 200, 200);

    livewire(UserProfileModal::class)
        ->call('openModal', 'profile')
        ->call('startEditingProfile')
        ->set('jenis_kelamin', 'P')
        ->set('nik', '3321010101950002')
        ->set('tempat_lahir', 'Demak')
        ->set('tanggal_lahir', '1995-05-10')
        ->set('pendidikan', 'S1 Statistika')
        ->set('avatar', $file)
        ->call('saveProfile')
        ->assertHasNoErrors();

    $user->refresh();
    expect($user->jenis_kelamin)->toBe('P')
        ->and($user->nik)->toBe('3321010101950002')
        ->and($user->tempat_lahir)->toBe('Demak')
        ->and($user->tanggal_lahir?->format('Y-m-d'))->toBe('1995-05-10')
        ->and($user->pendidikan)->toBe('S1 Statistika')
        ->and($user->avatar_url)->not->toBeNull();

    \Illuminate\Support\Facades\Storage::disk('public')->assertExists($user->avatar_url);
});

test('filament EditProfile page loads and saves tanggal_lahir, jenis_kelamin, pendidikan, and nik', function () {
    $pegawai = User::factory()->pegawai()->create([
        'phone' => '081234567890',
        'jenis_kelamin' => 'LK',
        'nik' => '3321010101900001',
    ]);
    $pegawai->employeeProfile()->create([
        'status_pegawai' => 'PNS',
        'agama' => 'Islam',
    ]);

    $this->actingAs($pegawai);

    livewire(\App\Filament\Pages\EditProfile::class)
        ->assertFormSet([
            'jenis_kelamin' => 'L',
            'nik' => '3321010101900001',
            'employeeProfile.status_pegawai' => 'PNS',
        ])
        ->fillForm([
            'tanggal_lahir' => '1992-08-17',
            'jenis_kelamin' => 'P',
            'pendidikan' => 'S2',
            'nik' => '3321010101900099',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $pegawai->refresh();
    expect($pegawai->tanggal_lahir?->format('Y-m-d'))->toBe('1992-08-17')
        ->and($pegawai->jenis_kelamin)->toBe('P')
        ->and($pegawai->pendidikan)->toBe('S2')
        ->and($pegawai->nik)->toBe('3321010101900099');
});

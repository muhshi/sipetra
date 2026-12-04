<?php

namespace App\Filament\Pages;

use App\Enums\IdentityType;
use App\Services\DinamitWebhookService;
use Filament\Auth\Pages\EditProfile as BaseEditProfile;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Hash;

class EditProfile extends BaseEditProfile
{
    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Informasi Akun')
                    ->description('Data utama akun Anda untuk masuk ke sistem.')
                    ->columnSpanFull()
                    ->schema([
                        $this->getNameFormComponent(),
                        $this->getEmailFormComponent(),
                        TextInput::make('password')
                            ->label('Password Baru')
                            ->password()
                            ->revealable(filament()->arePasswordsRevealable())
                            ->dehydrated(fn ($state) => filled($state))
                            ->dehydrateStateUsing(fn ($state) => Hash::make($state))
                            ->same('passwordConfirmation'),
                        TextInput::make('passwordConfirmation')
                            ->label('Konfirmasi Password Baru')
                            ->password()
                            ->revealable(filament()->arePasswordsRevealable())
                            ->required(fn (Get $get) => filled($get('password')))
                            ->dehydrated(false),
                    ]),

                Section::make('Profil Kepegawaian')
                    ->description('Data identitas dan kepegawaian Anda (Read-Only).')
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(3)
                            ->schema([
                                TextInput::make('nip')
                                    ->label('NIP Lama')
                                    ->disabled(),
                                TextInput::make('nip_baru')
                                    ->label('NIP Baru')
                                    ->disabled(),
                                TextInput::make('identity_type')
                                    ->label('Tipe User')
                                    ->formatStateUsing(fn ($state) => $state instanceof IdentityType ? $state->label() : $state)
                                    ->disabled(),
                            ]),
                        Grid::make(3)
                            ->schema([
                                TextInput::make('employeeProfile.tmt_cpns')
                                    ->label('TMT CPNS')
                                    ->disabled(),
                                TextInput::make('employeeProfile.tmt_pns')
                                    ->label('TMT PNS')
                                    ->disabled(),
                                TextInput::make('employeeProfile.tmt_golongan')
                                    ->label('TMT Golongan')
                                    ->disabled(),
                            ]),
                        Grid::make(3)
                            ->schema([
                                TextInput::make('employeeProfile.tmt_jabatan')
                                    ->label('TMT Jabatan')
                                    ->disabled(),
                                TextInput::make('employeeProfile.status_pegawai')
                                    ->label('Status Pegawai')
                                    ->disabled(),
                                TextInput::make('employeeProfile.agama')
                                    ->label('Agama')
                                    ->disabled(),
                            ]),
                        Grid::make(2)
                            ->schema([
                                TextInput::make('jabatan')
                                    ->disabled(),
                                TextInput::make('unit_kerja')
                                    ->disabled(),
                                TextInput::make('golongan')
                                    ->disabled(),
                                TextInput::make('masa_kerja')
                                    ->label('Masa Kerja')
                                    ->placeholder(fn ($record) => $record?->masa_kerja)
                                    ->disabled(),
                            ]),
                    ])
                    ->visible(fn () => in_array(auth()->user()->identity_type, [IdentityType::Pegawai, IdentityType::Admin])),

                Section::make('Data Personal')
                    ->description('Informasi kontak dan data pribadi yang dapat Anda perbarui.')
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextInput::make('phone')
                                    ->label('Nomor Telepon')
                                    ->tel(),
                                TextInput::make('nik')
                                    ->label('NIK (KTP)')
                                    ->maxLength(20),
                                Select::make('jenis_kelamin')
                                    ->label('Jenis Kelamin')
                                    ->options([
                                        'L' => 'Laki-laki',
                                        'P' => 'Perempuan',
                                    ])
                                    ->formatStateUsing(fn (?string $state): ?string => match (strtoupper(trim((string) $state))) {
                                        'LK', 'L' => 'L',
                                        'PR', 'P' => 'P',
                                        default => filled($state) ? $state : null,
                                    }),
                                TextInput::make('pendidikan')
                                    ->label('Pendidikan Terakhir')
                                    ->maxLength(100),
                                TextInput::make('tempat_lahir')
                                    ->label('Tempat Lahir')
                                    ->maxLength(100),
                                DatePicker::make('tanggal_lahir')
                                    ->label('Tanggal Lahir')
                                    ->displayFormat('Y-m-d')
                                    ->native(false),
                            ]),
                        TextInput::make('alamat')
                            ->label('Alamat Domisili'),
                        FileUpload::make('avatar_url')
                            ->label('Foto Profil')
                            ->avatar()
                            ->image()
                            ->disk('public')
                            ->imageEditor()
                            ->maxSize(2048)
                            ->directory('avatars')
                            ->visibility('public')
                            ->helperText('Format JPG/PNG/WebP. Maks. 2MB.'),
                    ]),

                Section::make('Informasi Rekening Bank')
                    ->description('Data rekening bank untuk keperluan pencairan honor atau tunjangan.')
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(3)
                            ->schema([
                                TextInput::make('nama_bank')
                                    ->label('Nama Bank')
                                    ->placeholder('contoh: (002) BANK BRI'),
                                TextInput::make('nomor_rekening')
                                    ->label('Nomor Rekening'),
                                TextInput::make('nama_pemilik_rekening')
                                    ->label('Nama Pemilik Rekening'),
                            ]),
                    ]),
            ]);
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $user = $this->getUser()->loadMissing('employeeProfile');
        $profile = $user->employeeProfile;

        if ($profile) {
            $data['employeeProfile'] = [
                'tmt_cpns' => $profile->tmt_cpns?->format('Y-m-d'),
                'tmt_pns' => $profile->tmt_pns?->format('Y-m-d'),
                'tmt_golongan' => $profile->tmt_golongan?->format('Y-m-d'),
                'tmt_jabatan' => $profile->tmt_jabatan?->format('Y-m-d'),
                'status_pegawai' => $profile->status_pegawai,
                'agama' => $profile->agama,
            ];
        }

        return $data;
    }

    protected function afterSave(): void
    {
        app(DinamitWebhookService::class)->notifyUserUpdated($this->getUser()->fresh());
    }
}

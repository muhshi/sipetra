<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Enums\IdentityType;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Hash;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Informasi Akun')
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextInput::make('name')
                                    ->label('Nama Lengkap')
                                    ->required()
                                    ->maxLength(255),
                                TextInput::make('email')
                                    ->label('Alamat Email')
                                    ->email()
                                    ->required()
                                    ->unique(ignoreRecord: true)
                                    ->maxLength(255),
                                TextInput::make('password')
                                    ->label('Password')
                                    ->password()
                                    ->dehydrated(fn ($state) => filled($state))
                                    ->dehydrateStateUsing(fn ($state) => Hash::make($state))
                                    ->required(fn (string $context): bool => $context === 'create')
                                    ->maxLength(255),
                                Select::make('roles')
                                    ->relationship('roles', 'name')
                                    ->multiple()
                                    ->preload()
                                    ->searchable()
                                    ->label('Roles'),
                            ]),
                        Grid::make(3)
                            ->schema([
                                Select::make('identity_type')
                                    ->label('Tipe Identitas')
                                    ->options(IdentityType::class)
                                    ->default(IdentityType::Admin)
                                    ->required()
                                    ->live(),
                                TextInput::make('phone')
                                    ->label('Nomor Telepon')
                                    ->tel()
                                    ->maxLength(255),
                                Toggle::make('is_active')
                                    ->label('Status Aktif')
                                    ->default(true)
                                    ->required()
                                    ->inline(false),
                            ]),
                    ]),

                Section::make('Profil Detil')
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(3)
                            ->schema([
                                TextInput::make('nip')
                                    ->label('NIP Lama (9 Digit)')
                                    ->maxLength(30)
                                    ->visible(fn ($get) => self::isIdentity($get('identity_type'), IdentityType::Pegawai)),
                                TextInput::make('nip_baru')
                                    ->label('NIP Baru (18 Digit)')
                                    ->maxLength(30)
                                    ->visible(fn ($get) => self::isIdentity($get('identity_type'), IdentityType::Pegawai)),
                                TextInput::make('sobat_id')
                                    ->label('Sobat ID')
                                    ->visible(fn ($get) => self::isIdentity($get('identity_type'), IdentityType::Mitra)),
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
                            ]),
                        Grid::make(2)
                            ->schema([
                                TextInput::make('jabatan')
                                    ->label('Jabatan'),
                                TextInput::make('unit_kerja')
                                    ->label('Unit Kerja'),
                                TextInput::make('kd_satker')
                                    ->label('Kode Satker'),
                                TextInput::make('golongan')
                                    ->label('Golongan'),
                            ]),
                        Grid::make(2)
                            ->schema([
                                TextInput::make('tempat_lahir')
                                    ->label('Tempat Lahir'),
                                DatePicker::make('tanggal_lahir')
                                    ->label('Tanggal Lahir')
                                    ->displayFormat('Y-m-d')
                                    ->native(false),
                            ]),
                        TextInput::make('pendidikan')
                            ->label('Pendidikan'),
                        TextInput::make('alamat')
                            ->label('Alamat Lengkap'),
                        FileUpload::make('avatar_url')
                            ->label('Avatar')
                            ->avatar()
                            ->image()
                            ->disk('public')
                            ->directory('avatars')
                            ->visibility('public')
                            ->imageEditor()
                            ->maxSize(2048)
                            ->helperText('Format JPG/PNG/WebP. Maks. 2MB.'),
                    ])
                    ->collapsible(),

                Section::make('Siklus Kontrak Mitra')
                    ->description('Informasi periode dan masa berlaku kontrak Mitra Statistik.')
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(3)
                            ->schema([
                                TextInput::make('period')
                                    ->label('Periode / Tahun')
                                    ->placeholder('contoh: 2026')
                                    ->maxLength(50),
                                DatePicker::make('contract_start')
                                    ->label('Mulai Kontrak')
                                    ->displayFormat('Y-m-d')
                                    ->native(false),
                                DatePicker::make('contract_end')
                                    ->label('Akhir Kontrak')
                                    ->displayFormat('Y-m-d')
                                    ->native(false),
                            ]),
                    ])
                    ->collapsible()
                    ->visible(fn ($record, $get) => self::isIdentity($record?->identity_type ?? $get('identity_type'), IdentityType::Mitra)),

                Section::make('Informasi Rekening Bank')
                    ->description('Data rekening bank untuk keperluan pembayaran honor/tunjangan (Pegawai & Mitra).')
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
                                    ->label('Nama Pemilik Rekening (Atas Nama)'),
                            ]),
                    ])
                    ->collapsible(),

                Section::make('Detil Kepegawaian (BPS)')
                    ->description('Data profil kepegawaian yang terhubung dengan data master.')
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(3)
                            ->schema([
                                DatePicker::make('employeeProfile.tmt_cpns')
                                    ->label('TMT CPNS')
                                    ->displayFormat('Y-m-d')
                                    ->native(false),
                                DatePicker::make('employeeProfile.tmt_pns')
                                    ->label('TMT PNS')
                                    ->displayFormat('Y-m-d')
                                    ->native(false),
                                DatePicker::make('employeeProfile.tmt_golongan')
                                    ->label('TMT Golongan')
                                    ->displayFormat('Y-m-d')
                                    ->native(false),
                            ]),
                        Grid::make(3)
                            ->schema([
                                DatePicker::make('employeeProfile.tmt_jabatan')
                                    ->label('TMT Jabatan')
                                    ->displayFormat('Y-m-d')
                                    ->native(false),
                                TextInput::make('employeeProfile.status_pegawai')
                                    ->label('Status Pegawai')
                                    ->placeholder('PNS, PPPK, dll'),
                                Select::make('employeeProfile.agama')
                                    ->label('Agama')
                                    ->options([
                                        'Islam' => 'Islam',
                                        'Protestan' => 'Protestan',
                                        'Katolik' => 'Katolik',
                                        'Hindu' => 'Hindu',
                                        'Budha' => 'Budha',
                                        'Konghucu' => 'Konghucu',
                                    ]),
                            ]),
                        Grid::make(2)
                            ->schema([
                                TextInput::make('employeeProfile.kd_gol')
                                    ->label('Kode Golongan')
                                    ->maxLength(20),
                                TextInput::make('employeeProfile.kd_jab')
                                    ->label('Kode Jabatan')
                                    ->maxLength(20),
                                TextInput::make('employeeProfile.mk_tahun')
                                    ->label('Masa Kerja (Tahun)')
                                    ->numeric()
                                    ->suffix('Tahun'),
                                TextInput::make('employeeProfile.mk_bulan')
                                    ->label('Masa Kerja (Bulan)')
                                    ->numeric()
                                    ->suffix('Bulan'),
                                TextInput::make('employeeProfile.no_ijazah')
                                    ->label('Nomor Ijazah')
                                    ->maxLength(100),
                                DatePicker::make('employeeProfile.tgl_ijazah')
                                    ->label('Tanggal Ijazah')
                                    ->displayFormat('Y-m-d')
                                    ->native(false),
                            ]),
                    ])
                    ->collapsible()
                    ->collapsed()
                    ->visible(fn ($record, $get) => self::isIdentity($record?->identity_type ?? $get('identity_type'), IdentityType::Pegawai)),
            ]);
    }

    private static function isIdentity(mixed $value, IdentityType $target): bool
    {
        if ($value instanceof IdentityType) {
            return $value === $target;
        }

        return IdentityType::tryFrom((string) $value) === $target;
    }
}

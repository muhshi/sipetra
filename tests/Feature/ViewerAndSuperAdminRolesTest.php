<?php

use App\Enums\IdentityType;
use App\Filament\Pages\ManagePortalSettings;
use App\Filament\Pages\SystemSettingsPage;
use App\Filament\Resources\Passport\ClientResource;
use App\Filament\Resources\Passport\Pages\ListClients;
use App\Filament\Resources\Passport\TokenResource;
use App\Filament\Resources\PortalAppResource;
use App\Filament\Resources\Roles\RoleResource;
use App\Filament\Resources\SsoAuditLogResource;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\UserResource;
use App\Filament\Widgets\LatestUsers;
use App\Filament\Widgets\PortalAppsWidget;
use App\Filament\Widgets\StatsOverview;
use App\Models\EmployeeProfile;
use App\Models\PassportClient;
use App\Models\PortalApp;
use App\Models\SsoAuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

use function Pest\Livewire\livewire;

uses(RefreshDatabase::class);

test('configure command assigns super_admin to target pegawai and viewer to admin@gmail.com', function () {
    Permission::firstOrCreate(['name' => 'ViewAny:User', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'View:User', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'Update:User', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'Delete:User', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'View:StatsOverview', 'guard_name' => 'web']);

    $superAdminRole = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
    $pegawaiRole = Role::firstOrCreate(['name' => 'pegawai', 'guard_name' => 'web']);
    $adminRole = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);

    $legacyAdmin = User::factory()->create([
        'email' => 'admin@gmail.com',
        'identity_type' => IdentityType::Admin,
        'is_active' => true,
    ]);
    $legacyAdmin->assignRole($superAdminRole);

    $muhshi = User::factory()->create([
        'email' => 'abdul.muhshi@bps.go.id',
        'identity_type' => IdentityType::Pegawai,
        'is_active' => true,
    ]);
    $muhshi->assignRole([$superAdminRole, $pegawaiRole]);

    $adib = User::factory()->create([
        'email' => 'muammal.adib@bps.go.id',
        'identity_type' => IdentityType::Pegawai,
        'is_active' => true,
    ]);
    $adib->assignRole([$adminRole, $pegawaiRole]);

    $this->artisan('app:configure-viewer-and-super-admins')->assertSuccessful();

    $legacyAdmin->refresh();
    $muhshi->refresh();
    $adib->refresh();

    expect($legacyAdmin->getRoleNames()->all())->toBe(['viewer'])
        ->and($muhshi->hasRole('super_admin'))->toBeTrue()
        ->and($muhshi->hasRole('pegawai'))->toBeTrue()
        ->and($adib->hasRole('super_admin'))->toBeTrue()
        ->and($adib->hasRole('pegawai'))->toBeTrue();

    $viewerRole = Role::findByName('viewer', 'web');
    expect($viewerRole->hasPermissionTo('ViewAny:User'))->toBeTrue()
        ->and($viewerRole->hasPermissionTo('View:User'))->toBeTrue()
        ->and($viewerRole->hasPermissionTo('View:StatsOverview'))->toBeTrue()
        ->and($viewerRole->hasPermissionTo('Update:User'))->toBeFalse()
        ->and($viewerRole->hasPermissionTo('Delete:User'))->toBeFalse();
});

test('viewer role can view all resources and widgets without create update or delete access', function () {
    $viewPermissions = [
        'ViewAny:User',
        'View:User',
        'ViewAny:Role',
        'View:Role',
        'ViewAny:PortalApp',
        'View:PortalApp',
        'ViewAny:SsoAuditLog',
        'View:SsoAuditLog',
        'ViewAny:PassportClient',
        'View:PassportClient',
        'ViewAny:Token',
        'View:Token',
        'ViewAny:EmployeeProfile',
        'View:EmployeeProfile',
        'View:StatsOverview',
        'View:LatestUsers',
        'View:PortalAppsWidget',
    ];

    foreach ($viewPermissions as $permissionName) {
        Permission::firstOrCreate(['name' => $permissionName, 'guard_name' => 'web']);
    }
    foreach (['Create:User', 'Update:User', 'Delete:User', 'DeleteAny:User', 'Create:PassportClient', 'Update:PassportClient', 'Delete:PassportClient'] as $writePermission) {
        Permission::firstOrCreate(['name' => $writePermission, 'guard_name' => 'web']);
    }

    $viewer = User::factory()->create([
        'email' => 'admin@gmail.com',
        'identity_type' => IdentityType::Admin,
        'is_active' => true,
    ]);

    $this->artisan('app:configure-viewer-and-super-admins')->assertSuccessful();

    $this->actingAs($viewer->fresh());

    expect(ClientResource::canViewAny())->toBeTrue()
        ->and(TokenResource::canViewAny())->toBeTrue()
        ->and(SsoAuditLogResource::canViewAny())->toBeTrue()
        ->and(PortalAppResource::canViewAny())->toBeTrue()
        ->and(RoleResource::canViewAny())->toBeTrue()
        ->and(UserResource::canViewAny())->toBeTrue()
        ->and(StatsOverview::canView())->toBeTrue()
        ->and(LatestUsers::canView())->toBeTrue()
        ->and(PortalAppsWidget::canView())->toBeTrue();

    expect(Gate::allows('viewAny', User::class))->toBeTrue()
        ->and(Gate::allows('view', $viewer))->toBeTrue()
        ->and(Gate::allows('create', User::class))->toBeFalse()
        ->and(Gate::allows('update', $viewer))->toBeFalse()
        ->and(Gate::allows('delete', $viewer))->toBeFalse()
        ->and(Gate::allows('viewAny', PassportClient::class))->toBeTrue()
        ->and(Gate::allows('create', PassportClient::class))->toBeFalse()
        ->and(Gate::allows('viewAny', PortalApp::class))->toBeTrue()
        ->and(Gate::allows('create', PortalApp::class))->toBeFalse()
        ->and(Gate::allows('viewAny', SsoAuditLog::class))->toBeTrue()
        ->and(Gate::allows('viewAny', EmployeeProfile::class))->toBeTrue()
        ->and(Gate::allows('create', EmployeeProfile::class))->toBeFalse();

    expect(ManagePortalSettings::canAccess())->toBeFalse()
        ->and(SystemSettingsPage::canAccess())->toBeFalse();

    livewire(ListUsers::class)
        ->assertTableActionHidden('revoke_sessions', $viewer)
        ->assertActionHidden('sync_pegawai');

    livewire(ListClients::class)
        ->assertActionHidden('generate_master_token');
});

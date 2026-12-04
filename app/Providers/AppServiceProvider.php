<?php

namespace App\Providers;

use App\Http\Controllers\Auth\OAuthAuthorizationController;
use App\Models\Passport\Client;
use App\Models\PassportClient;
use App\Models\SsoAuditLog;
use App\Policies\ClientPolicy;
use App\Policies\PassportScopeActionPolicy;
use App\Policies\PassportScopeResourcePolicy;
use App\Policies\RolePolicy;
use App\Policies\SsoAuditLogPolicy;
use App\Settings\SystemSettings;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Http\Controllers\AuthorizationController as PassportAuthorizationController;
use Laravel\Passport\Passport;
use N3XT0R\LaravelPassportAuthorizationCore\Models\PassportScopeAction;
use N3XT0R\LaravelPassportAuthorizationCore\Models\PassportScopeResource;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(PassportAuthorizationController::class, OAuthAuthorizationController::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        Gate::policy(PassportClient::class, ClientPolicy::class);
        Gate::policy(Client::class, ClientPolicy::class);
        Gate::policy(SsoAuditLog::class, SsoAuditLogPolicy::class);
        Gate::policy(Role::class, RolePolicy::class);
        Gate::policy(PassportScopeAction::class, PassportScopeActionPolicy::class);
        Gate::policy(PassportScopeResource::class, PassportScopeResourcePolicy::class);

        Passport::useClientModel(PassportClient::class);

        Passport::authorizationView(function ($parameters) {
            return view('vendor.passport.authorize', $parameters);
        });

        Passport::tokensCan([
            'profile:read' => 'Baca informasi profil dasar (nama, email, avatar, tipe user)',
            'identity_pegawai:read' => 'Identitas khusus pegawai (NIP Baru/Lama)',
            'identity_mitra:read' => 'Baca identitas khusus mitra (SOBAT ID, NIK)',
            'employee:read' => 'Baca data detil kepegawaian (Jabatan, Golongan, Masa Kerja, Agama, dsb)',
            'contact:read' => 'Baca data kontak (Nomor HP, Alamat)',
            'roles:read' => 'Baca hak akses (Roles & Permissions)',
        ]);

        Passport::tokensExpireIn(now()->addHour());
        Passport::refreshTokensExpireIn(now()->addDays(30));
        Passport::personalAccessTokensExpireIn(now()->addMonths(6));

        try {
            if (Schema::hasTable('settings')) {
                $settings = app(SystemSettings::class);
                config(['session.lifetime' => $settings->session_lifetime]);
            }
        } catch (\Throwable $th) {
            // Ignore if settings migration hasn't run
        }
    }
}

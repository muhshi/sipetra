<?php

use App\Models\User;
use App\Services\DinamitWebhookService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

test('dinamit webhook service posts user payload when configured and never throws on failure', function () {
    Config::set('services.dinamit.webhook_url', 'https://dinamit.test/api/webhooks/sipetra/user-updated');
    Config::set('services.dinamit.webhook_secret', 'secret-token');

    Http::fake([
        'https://dinamit.test/*' => Http::response(['status' => 'synced'], 200),
    ]);

    $user = User::factory()->pegawai()->create([
        'name' => 'Budi Santoso',
        'nip_baru' => '199001012015031001',
    ]);

    app(DinamitWebhookService::class)->notifyUserUpdated($user);

    Http::assertSent(function ($request) use ($user) {
        return $request->url() === 'https://dinamit.test/api/webhooks/sipetra/user-updated'
            && $request->hasHeader('X-Sipetra-Webhook-Secret', 'secret-token')
            && $request['id'] === $user->id
            && $request['nip_baru'] === '199001012015031001';
    });

    // Even if DINAMIT returns 500 or throws, it must not throw
    Http::fake([
        'https://dinamit.test/*' => Http::response('Server Error', 500),
    ]);

    app(DinamitWebhookService::class)->notifyUserUpdated($user);
    expect(true)->toBeTrue();
});

<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class DinamitWebhookService
{
    /**
     * Best-effort notification to DINAMIT when a user profile is updated in SIPETRA.
     * Never throws or blocks the caller if DINAMIT is unreachable or unconfigured.
     */
    public function notifyUserUpdated(User $user): void
    {
        $url = trim((string) config('services.dinamit.webhook_url'));
        $secret = trim((string) config('services.dinamit.webhook_secret'));

        if ($url === '' || $secret === '') {
            return;
        }

        try {
            $payload = [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'nip' => $user->nip,
                'nip_baru' => $user->nip_baru,
                'nik' => $user->nik,
                'jabatan' => $user->jabatan,
                'golongan' => $user->golongan,
                'phone' => $user->phone,
                'alamat' => $user->alamat,
                'jenis_kelamin' => $user->jenis_kelamin,
                'tempat_lahir' => $user->tempat_lahir,
                'tanggal_lahir' => $user->tanggal_lahir?->format('Y-m-d'),
                'avatar_url' => $user->avatar_url,
                'is_active' => (bool) $user->is_active,
            ];

            $response = Http::timeout(3)
                ->withHeaders(['X-Sipetra-Webhook-Secret' => $secret])
                ->post($url, $payload);

            if (! $response->successful()) {
                Log::warning('DINAMIT webhook returned non-2xx status', [
                    'status' => $response->status(),
                    'user_id' => $user->id,
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('DINAMIT webhook failed: '.$e->getMessage(), [
                'user_id' => $user->id,
            ]);
        }
    }
}

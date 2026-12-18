<?php

namespace Platform\TeamConnectors\Services;

use Illuminate\Support\Facades\Http;
use Platform\TeamConnectors\Models\TeamConnectorProviderConnection;

/**
 * Prüft eine Provider-Verbindung live gegen die Anbieter-API und setzt Status,
 * last_tested_at und last_error. Für Postmark werden — wenn ein Account-Token
 * hinterlegt ist — zusätzlich die Sende-Domains synchronisiert.
 *
 * Postmark-Tokens:
 *   - server_token  → Versand + Server-Check (GET /server)
 *   - account_token → Domains/Sender Signatures (GET /domains), optional
 */
class ConnectionTestService
{
    /**
     * @return array{ok:bool,status:string,error?:string,server?:string,phone?:string,domains_synced?:int,domain_sync?:bool}
     */
    public function test(TeamConnectorProviderConnection $connection): array
    {
        return match ($connection->provider) {
            'postmark' => $this->testPostmark($connection),
            'whatsapp' => $this->testWhatsapp($connection),
            default => $this->fail($connection, 'Unbekannter Provider.'),
        };
    }

    protected function testPostmark(TeamConnectorProviderConnection $connection): array
    {
        $creds = is_array($connection->credentials) ? $connection->credentials : [];
        $serverToken = (string) ($creds['server_token'] ?? '');
        if ($serverToken === '') {
            return $this->fail($connection, 'server_token fehlt.');
        }

        $response = Http::withHeaders([
            'Accept' => 'application/json',
            'X-Postmark-Server-Token' => $serverToken,
        ])->get('https://api.postmarkapp.com/server');

        if ($response->failed()) {
            return $this->fail($connection, 'Postmark-Server-Token ungültig: ' . ($response->json('Message') ?? $response->status()));
        }

        $accountToken = (string) ($creds['account_token'] ?? '');
        $domainsSynced = $accountToken !== '' ? $this->syncPostmarkDomains($connection, $accountToken) : 0;

        return $this->ok($connection, [
            'server' => $response->json('Name'),
            'domain_sync' => $accountToken !== '',
            'domains_synced' => $domainsSynced,
        ]);
    }

    /**
     * Zieht die Domains eines Postmark-Accounts und spiegelt sie in die
     * Domain-Tabelle (verifiziert = DKIM + Return-Path verifiziert).
     */
    protected function syncPostmarkDomains(TeamConnectorProviderConnection $connection, string $accountToken): int
    {
        $response = Http::withHeaders([
            'Accept' => 'application/json',
            'X-Postmark-Account-Token' => $accountToken,
        ])->get('https://api.postmarkapp.com/domains', ['count' => 500, 'offset' => 0]);

        if ($response->failed()) {
            return 0;
        }

        $count = 0;
        foreach ($response->json('Domains', []) as $domain) {
            $name = strtolower(trim((string) ($domain['Name'] ?? '')));
            if ($name === '') {
                continue;
            }

            $verified = (bool) ($domain['DKIMVerified'] ?? false) && (bool) ($domain['ReturnPathDomainVerified'] ?? false);

            $connection->domains()->updateOrCreate(
                ['domain' => $name, 'purpose' => 'sending'],
                [
                    'is_verified' => $verified,
                    'verified_at' => $verified ? now() : null,
                    'last_checked_at' => now(),
                    'last_error' => null,
                    'meta' => ['postmark_id' => $domain['ID'] ?? null],
                ],
            );
            $count++;
        }

        return $count;
    }

    protected function testWhatsapp(TeamConnectorProviderConnection $connection): array
    {
        $creds = is_array($connection->credentials) ? $connection->credentials : [];
        $phoneNumberId = (string) ($creds['phone_number_id'] ?? '');
        $accessToken = (string) ($creds['access_token'] ?? '');
        if ($phoneNumberId === '' || $accessToken === '') {
            return $this->fail($connection, 'phone_number_id/access_token fehlt.');
        }

        $response = Http::withToken($accessToken)
            ->get("https://graph.facebook.com/v21.0/{$phoneNumberId}", ['fields' => 'display_phone_number,verified_name']);

        if ($response->failed()) {
            return $this->fail($connection, 'WhatsApp-Zugang ungültig: ' . ($response->json('error.message') ?? $response->status()));
        }

        return $this->ok($connection, ['phone' => $response->json('display_phone_number')]);
    }

    protected function ok(TeamConnectorProviderConnection $connection, array $meta = []): array
    {
        $connection->forceFill([
            'status' => 'active',
            'last_tested_at' => now(),
            'last_error' => null,
        ])->save();

        return array_merge(['ok' => true, 'status' => 'active'], $meta);
    }

    protected function fail(TeamConnectorProviderConnection $connection, string $error): array
    {
        $connection->forceFill([
            'status' => 'error',
            'last_tested_at' => now(),
            'last_error' => $error,
        ])->save();

        return ['ok' => false, 'status' => 'error', 'error' => $error];
    }
}

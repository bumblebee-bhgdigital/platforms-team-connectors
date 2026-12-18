<?php

namespace Platform\TeamConnectors\Services\Whatsapp;

use Illuminate\Support\Facades\Http;
use Platform\Core\Models\User;
use Platform\TeamConnectors\Contracts\OutboundChannelService;
use Platform\TeamConnectors\Models\TeamConnectorChannel;
use Platform\TeamConnectors\Models\TeamConnectorLog;
use Platform\TeamConnectors\Models\TeamConnectorMessage;
use Platform\TeamConnectors\Services\ThreadingService;

/**
 * Versand über die WhatsApp Cloud API (Meta Graph).
 *
 * Erwartete Credentials auf der Provider-Verbindung:
 *   { "phone_number_id": "...", "access_token": "..." }.
 *
 * $message (eines von):
 *   - ['type' => 'text', 'text'|'body' => string]
 *   - ['type' => 'template', 'template' => <Meta template object>]
 *   - ['type' => 'interactive', 'interactive' => <Meta interactive object>, 'display' => string]
 */
class WhatsAppChannelService implements OutboundChannelService
{
    protected string $apiVersion = 'v21.0';

    public function provider(): string
    {
        return 'whatsapp';
    }

    public function send(TeamConnectorChannel $channel, string $to, array $message, array $opt = []): TeamConnectorMessage
    {
        $this->assertChannel($channel);

        $creds = $this->credentials($channel);
        $phoneNumberId = (string) ($creds['phone_number_id'] ?? '');
        $accessToken = (string) ($creds['access_token'] ?? '');
        if ($phoneNumberId === '' || $accessToken === '') {
            throw new \RuntimeException('WhatsApp phone_number_id/access_token fehlt in der Provider-Verbindung.');
        }

        $type = (string) ($message['type'] ?? 'text');
        [$payloadPart, $displayBody] = $this->buildPayload($type, $message);

        // Thread je Gegenstelle (WhatsApp korreliert über die Telefonnummer).
        $thread = app(ThreadingService::class)->startOutbound($channel, $to, $opt['thread_token'] ?? null);

        $payload = array_merge([
            'messaging_product' => 'whatsapp',
            'to' => $to,
        ], $payloadPart);

        $response = Http::withHeaders([
            'Authorization' => "Bearer {$accessToken}",
            'Content-Type' => 'application/json',
        ])->post("https://graph.facebook.com/{$this->apiVersion}/{$phoneNumberId}/messages", $payload);

        if ($response->failed()) {
            TeamConnectorLog::record('message.sent', 'error', 'WhatsApp-Versand fehlgeschlagen', [
                'status' => $response->status(),
                'body' => $response->json(),
            ], ['team_id' => $channel->team_id, 'channel_id' => $channel->id, 'channel_type' => $channel->type, 'recipient' => $to]);

            $err = $response->json('error.message') ?? (string) $response->status();
            throw new \RuntimeException("WhatsApp-Versand fehlgeschlagen: {$err}");
        }

        $externalId = $response->json('messages.0.id');

        $msg = TeamConnectorMessage::create([
            'channel_id' => $channel->id,
            'team_id' => $channel->team_id,
            'thread_id' => $thread->id,
            'direction' => 'outbound',
            'external_id' => $externalId,
            'from_identifier' => $channel->sender_identifier,
            'to_identifier' => $to,
            'subject' => null,
            'body' => $displayBody,
            'status' => 'sent',
            'sent_at' => now(),
            'created_by_user_id' => ($opt['sender'] ?? null) instanceof User ? $opt['sender']->id : null,
            'meta' => ['type' => $type, 'thread_token' => $thread->token],
        ]);

        TeamConnectorLog::record('message.sent', 'ok', 'WhatsApp-Nachricht gesendet', [
            'external_id' => $externalId,
            'type' => $type,
            'thread_id' => $thread->id,
            'thread_token' => $thread->token,
        ], ['team_id' => $channel->team_id, 'channel_id' => $channel->id, 'channel_type' => $channel->type, 'recipient' => $to, 'external_id' => $externalId]);

        return $msg;
    }

    /**
     * @return array{0: array<string,mixed>, 1: string} [Graph-Payload-Teil, Anzeige-Body]
     */
    protected function buildPayload(string $type, array $message): array
    {
        return match ($type) {
            'template' => [
                ['type' => 'template', 'template' => $message['template'] ?? []],
                'Template: ' . ($message['template']['name'] ?? ''),
            ],
            'interactive' => [
                ['type' => 'interactive', 'interactive' => $message['interactive'] ?? []],
                (string) ($message['display'] ?? ''),
            ],
            default => [
                ['type' => 'text', 'text' => ['body' => (string) ($message['text'] ?? $message['body'] ?? '')]],
                (string) ($message['text'] ?? $message['body'] ?? ''),
            ],
        };
    }

    protected function assertChannel(TeamConnectorChannel $channel): void
    {
        if ($channel->provider !== 'whatsapp' || $channel->type !== 'whatsapp') {
            throw new \InvalidArgumentException('Kanal muss provider=whatsapp und type=whatsapp sein.');
        }
    }

    /** @return array<string,mixed> */
    protected function credentials(TeamConnectorChannel $channel): array
    {
        $channel->loadMissing('providerConnection');
        $creds = $channel->providerConnection?->credentials;

        return is_array($creds) ? $creds : [];
    }
}

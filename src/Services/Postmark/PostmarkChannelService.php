<?php

namespace Platform\TeamConnectors\Services\Postmark;

use Illuminate\Support\Facades\Http;
use Platform\Core\Models\User;
use Platform\TeamConnectors\Contracts\OutboundChannelService;
use Platform\TeamConnectors\Models\TeamConnectorChannel;
use Platform\TeamConnectors\Models\TeamConnectorLog;
use Platform\TeamConnectors\Models\TeamConnectorMessage;
use Platform\TeamConnectors\Services\ThreadingService;

/**
 * Versand über Postmark (REST, ohne SDK — bewusst CRM-frei).
 *
 * Erwartete Credentials auf der Provider-Verbindung: { "server_token": "..." }.
 *
 * $message:
 *   - subject  string
 *   - html|body string  (HTML-Inhalt)
 *   - text     string   (optional; sonst aus HTML abgeleitet)
 * $opt:
 *   - sender   User      (für From-Name)
 *   - cc, bcc, reply_to string
 *   - tag, message_stream string
 *   - track_opens bool (Standard true)
 */
class PostmarkChannelService implements OutboundChannelService
{
    protected string $endpoint = 'https://api.postmarkapp.com/email';

    public function provider(): string
    {
        return 'postmark';
    }

    public function send(TeamConnectorChannel $channel, string $to, array $message, array $opt = []): TeamConnectorMessage
    {
        $this->assertChannel($channel);

        $serverToken = (string) ($this->credentials($channel)['server_token'] ?? '');
        if ($serverToken === '') {
            throw new \RuntimeException('Postmark server_token fehlt in der Provider-Verbindung.');
        }

        $subject = (string) ($message['subject'] ?? '');
        $htmlBody = (string) ($message['html'] ?? $message['body'] ?? '');
        $textBody = (string) ($message['text'] ?? strip_tags($htmlBody));

        // Thread auflösen und das Korrelations-Token mitschleppen: als
        // X-Conversation-Token-Header UND als [conv:TOKEN]-Body-Marker.
        $threading = app(ThreadingService::class);
        $thread = $threading->startOutbound($channel, $to, $opt['thread_token'] ?? null);
        [$htmlBody, $textBody] = $threading->embedEmailBodies($htmlBody, $textBody, $thread->token);

        $fromName = $this->fromName($channel, $opt);
        $from = $fromName ? "{$fromName} <{$channel->sender_identifier}>" : (string) $channel->sender_identifier;

        $payload = array_filter([
            'From' => $from,
            'To' => $to,
            'Subject' => $subject,
            'HtmlBody' => $htmlBody !== '' ? $htmlBody : null,
            'TextBody' => $textBody !== '' ? $textBody : null,
            'Cc' => $opt['cc'] ?? null,
            'Bcc' => $opt['bcc'] ?? null,
            'ReplyTo' => $opt['reply_to'] ?? null,
            'Tag' => $opt['tag'] ?? null,
            'MessageStream' => $opt['message_stream'] ?? null,
            'TrackOpens' => $opt['track_opens'] ?? true,
            'Headers' => [['Name' => 'X-Conversation-Token', 'Value' => $thread->token]],
        ], fn ($v) => $v !== null);

        $response = Http::withHeaders([
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'X-Postmark-Server-Token' => $serverToken,
        ])->post($this->endpoint, $payload);

        if ($response->failed()) {
            TeamConnectorLog::record('message.sent', 'error', 'Postmark-Versand fehlgeschlagen', [
                'status' => $response->status(),
                'body' => $response->json(),
            ], ['team_id' => $channel->team_id, 'channel_id' => $channel->id, 'channel_type' => $channel->type, 'recipient' => $to]);

            throw new \RuntimeException('Postmark-Versand fehlgeschlagen: ' . ($response->json('Message') ?? $response->status()));
        }

        $externalId = $response->json('MessageID');

        $mail = TeamConnectorMessage::create([
            'channel_id' => $channel->id,
            'team_id' => $channel->team_id,
            'thread_id' => $thread->id,
            'direction' => 'outbound',
            'external_id' => $externalId,
            'from_identifier' => $from,
            'to_identifier' => $to,
            'subject' => $subject,
            'body' => $htmlBody,
            'status' => 'sent',
            'sent_at' => now(),
            'created_by_user_id' => ($opt['sender'] ?? null) instanceof User ? $opt['sender']->id : null,
            'meta' => array_filter(['cc' => $opt['cc'] ?? null, 'bcc' => $opt['bcc'] ?? null, 'thread_token' => $thread->token]),
        ]);

        TeamConnectorLog::record('message.sent', 'ok', 'E-Mail gesendet', [
            'external_id' => $externalId,
            'thread_id' => $thread->id,
            'thread_token' => $thread->token,
        ], ['team_id' => $channel->team_id, 'channel_id' => $channel->id, 'channel_type' => $channel->type, 'recipient' => $to, 'external_id' => $externalId]);

        return $mail;
    }

    protected function assertChannel(TeamConnectorChannel $channel): void
    {
        if ($channel->provider !== 'postmark' || $channel->type !== 'email') {
            throw new \InvalidArgumentException('Kanal muss provider=postmark und type=email sein.');
        }
    }

    /** @return array<string,mixed> */
    protected function credentials(TeamConnectorChannel $channel): array
    {
        $channel->loadMissing('providerConnection');
        $creds = $channel->providerConnection?->credentials;

        return is_array($creds) ? $creds : [];
    }

    protected function fromName(TeamConnectorChannel $channel, array $opt): ?string
    {
        $sender = $opt['sender'] ?? null;
        if ($sender instanceof User) {
            $name = $sender->fullname
                ?? trim(($sender->first_name ?? '') . ' ' . ($sender->last_name ?? ''))
                ?: null;
            if ($name) {
                return $name;
            }
        }

        return $channel->name ?: null;
    }
}

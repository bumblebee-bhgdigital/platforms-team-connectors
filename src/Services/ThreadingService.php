<?php

namespace Platform\TeamConnectors\Services;

use Illuminate\Support\Str;
use Platform\TeamConnectors\Models\TeamConnectorChannel;
use Platform\TeamConnectors\Models\TeamConnectorThread;

/**
 * Agnostische Thread-/Korrelations-Schicht.
 *
 * Erzeugt und löst Konversations-Threads auf — kanaltyp-bewusst, aber ohne
 * Wissen über Konsumenten (Service Point o. a.):
 *
 *   - E-Mail:    Korrelation über ein Token (ULID), das ausgehend als
 *                X-Conversation-Token-Header UND als [conv:TOKEN]-Body-Marker
 *                mitgeschleppt und eingehend wieder aufgelöst wird.
 *   - WhatsApp:  ein Thread je Gegenstelle (Telefonnummer).
 *
 * Die Binding-Info (consumer_key + context) „klebt" am Thread, damit
 * Folgenachrichten sticky zum gleichen Konsumenten/Kontext laufen.
 */
class ThreadingService
{
    /** Token-Marker im Body, überlebt zitierte Antworten. */
    protected string $tokenPattern = '/\[conv:([0-9A-Z]{26})\]/';

    public function generateToken(): string
    {
        return Str::ulid()->toBase32();
    }

    public function marker(string $token): string
    {
        return "[conv:{$token}]";
    }

    /**
     * Hängt den Token-Marker ans E-Mail-Body an: sichtbar-unauffällig im Text,
     * als winziger hellgrauer Block im HTML (bleibt im DOM → überlebt Zitate).
     *
     * @return array{0:string,1:string} [html, text]
     */
    public function embedEmailBodies(string $html, string $text, string $token): array
    {
        $marker = $this->marker($token);

        if ($html !== '') {
            $html .= "\n<div style=\"color:#fafafa;font-size:1px;line-height:1px\">{$marker}</div>";
        }
        $text = $text !== '' ? $text . "\n\n{$marker}" : $marker;

        return [$html, $text];
    }

    public function extractTokenFromText(?string $text): ?string
    {
        if (is_string($text) && $text !== '' && preg_match($this->tokenPattern, $text, $m)) {
            return $m[1];
        }

        return null;
    }

    /**
     * Löst den eingehenden Thread auf.
     *
     * @param array{token?:?string,remote?:?string,subject?:?string} $candidates
     * @return array{0:TeamConnectorThread,1:bool} [thread, isNew]
     */
    public function resolveInbound(TeamConnectorChannel $channel, string $channelType, array $candidates): array
    {
        $token = $candidates['token'] ?? null;
        $remote = $candidates['remote'] ?? null;
        $subject = $candidates['subject'] ?? null;

        // Nicht-token-fähige Kanäle (WhatsApp …): Thread je Gegenstelle.
        if ($channelType !== 'email') {
            $thread = TeamConnectorThread::firstOrCreate(
                ['channel_id' => $channel->id, 'remote_identifier' => $remote],
                $this->defaults($channel, $channelType, $this->generateToken(), $remote, $subject),
            );

            return $this->touchInbound($thread, $remote, $subject);
        }

        // E-Mail: bekanntes Token → selber Thread, sonst neuer.
        if (is_string($token) && $token !== '') {
            $thread = TeamConnectorThread::firstOrCreate(
                ['channel_id' => $channel->id, 'token' => $token],
                $this->defaults($channel, $channelType, $token, $remote, $subject),
            );

            return $this->touchInbound($thread, $remote, $subject);
        }

        $thread = TeamConnectorThread::create(
            $this->defaults($channel, $channelType, $this->generateToken(), $remote, $subject)
            + ['channel_id' => $channel->id],
        );

        return $this->touchInbound($thread, $remote, $subject);
    }

    /**
     * Ermittelt/erzeugt den Thread für einen ausgehenden Versand. Mit $token
     * wird in einen bestehenden Thread geantwortet, sonst beginnt ein neuer.
     */
    public function startOutbound(TeamConnectorChannel $channel, string $to, ?string $token = null): TeamConnectorThread
    {
        $channelType = $channel->type;

        if ($channelType !== 'email') {
            $thread = TeamConnectorThread::firstOrCreate(
                ['channel_id' => $channel->id, 'remote_identifier' => $to],
                $this->defaults($channel, $channelType, $this->generateToken(), $to, null),
            );
        } elseif (is_string($token) && $token !== '') {
            $thread = TeamConnectorThread::firstOrCreate(
                ['channel_id' => $channel->id, 'token' => $token],
                $this->defaults($channel, $channelType, $token, $to, null),
            );
        } else {
            $thread = TeamConnectorThread::create(
                $this->defaults($channel, $channelType, $this->generateToken(), $to, null)
                + ['channel_id' => $channel->id],
            );
        }

        $thread->forceFill(['last_direction' => 'outbound', 'last_message_at' => now()])->save();

        return $thread;
    }

    /** Heftet die Konsumenten-Bindung an den Thread (nur, wenn noch unbunden). */
    public function bindThread(TeamConnectorThread $thread, string $consumerKey, ?string $contextType, ?int $contextId): void
    {
        if ($thread->consumer_key === null) {
            $thread->forceFill([
                'consumer_key' => $consumerKey,
                'context_type' => $contextType,
                'context_id' => $contextId,
            ])->save();
        }
    }

    /**
     * @return array<string,mixed>
     */
    protected function defaults(TeamConnectorChannel $channel, string $channelType, string $token, ?string $remote, ?string $subject): array
    {
        return [
            'team_id' => $channel->team_id,
            'channel_type' => $channelType,
            'token' => $token,
            'remote_identifier' => $remote,
            'subject' => $subject,
            'status' => 'open',
        ];
    }

    /**
     * @return array{0:TeamConnectorThread,1:bool}
     */
    protected function touchInbound(TeamConnectorThread $thread, ?string $remote, ?string $subject): array
    {
        $isNew = $thread->wasRecentlyCreated;

        $thread->last_direction = 'inbound';
        $thread->last_message_at = now();
        if (!$thread->remote_identifier && $remote) {
            $thread->remote_identifier = $remote;
        }
        if (!$thread->subject && $subject) {
            $thread->subject = $subject;
        }
        $thread->save();

        return [$thread, $isNew];
    }
}

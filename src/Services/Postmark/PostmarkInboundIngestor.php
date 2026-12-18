<?php

namespace Platform\TeamConnectors\Services\Postmark;

use Platform\TeamConnectors\Inbound\InboundContext;
use Platform\TeamConnectors\Models\TeamConnectorChannel;
use Platform\TeamConnectors\Services\ThreadingService;

/**
 * Parst ein Postmark-Inbound-Payload zu InboundContext(en).
 *
 * Der Kanal wird über die Empfänger-Adresse (To/Cc) gegen
 * channel.sender_identifier aufgelöst. Das Konversations-Token wird aus dem
 * X-Conversation-Token-Header oder dem [conv:TOKEN]-Body-Marker gezogen.
 */
class PostmarkInboundIngestor
{
    public function __construct(
        protected ThreadingService $threading,
    ) {
    }

    /**
     * @param array $payload Postmark-Inbound-JSON
     * @return InboundContext[]
     */
    public function ingest(array $payload): array
    {
        $recipients = $this->recipientEmails($payload);
        $channel = $this->resolveChannel($recipients);
        if (!$channel) {
            return [];
        }

        $from = $this->emailOf($payload['FromFull'] ?? null) ?? ($payload['From'] ?? null);

        return [new InboundContext(
            channelType: 'email',
            channelId: "email:{$channel->id}",
            externalId: $payload['MessageID'] ?? null,
            from: $from,
            to: $channel->sender_identifier,
            subject: $payload['Subject'] ?? null,
            body: $payload['HtmlBody'] ?? ($payload['TextBody'] ?? null),
            raw: $payload,
            tokenCandidate: $this->extractToken($payload),
        )];
    }

    /**
     * Zieht den Konversations-Token: zuerst aus dem X-Conversation-Token-Header
     * der Original-Mail (Postmark liefert ihn unter Headers mit), sonst aus dem
     * [conv:TOKEN]-Marker im Body (überlebt zitierte Antworten).
     */
    protected function extractToken(array $payload): ?string
    {
        foreach ($payload['Headers'] ?? [] as $header) {
            if (!is_array($header)) {
                continue;
            }
            if (strcasecmp((string) ($header['Name'] ?? ''), 'X-Conversation-Token') === 0) {
                $value = trim((string) ($header['Value'] ?? ''));
                if ($value !== '') {
                    return $value;
                }
            }
        }

        return $this->threading->extractTokenFromText($payload['TextBody'] ?? null)
            ?? $this->threading->extractTokenFromText($payload['HtmlBody'] ?? null);
    }

    /**
     * @return string[] alle Empfänger-Adressen (lowercase)
     */
    protected function recipientEmails(array $payload): array
    {
        $emails = [];

        foreach (['ToFull', 'CcFull'] as $key) {
            foreach ($payload[$key] ?? [] as $entry) {
                if (!empty($entry['Email'])) {
                    $emails[] = mb_strtolower(trim((string) $entry['Email']));
                }
            }
        }

        if (!empty($payload['To']) && empty($emails)) {
            $emails[] = mb_strtolower(trim((string) $payload['To']));
        }

        return array_values(array_unique($emails));
    }

    protected function resolveChannel(array $recipients): ?TeamConnectorChannel
    {
        if (empty($recipients)) {
            return null;
        }

        return TeamConnectorChannel::query()
            ->where('type', 'email')
            ->where('is_active', true)
            ->whereIn('sender_identifier', $recipients)
            ->first();
    }

    protected function emailOf(?array $full): ?string
    {
        return $full['Email'] ?? null;
    }
}

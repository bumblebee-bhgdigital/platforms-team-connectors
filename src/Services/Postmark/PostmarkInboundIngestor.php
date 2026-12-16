<?php

namespace Platform\TeamConnectors\Services\Postmark;

use Platform\TeamConnectors\Inbound\InboundContext;
use Platform\TeamConnectors\Models\TeamConnectorChannel;

/**
 * Parst ein Postmark-Inbound-Payload zu InboundContext(en).
 *
 * Der Kanal wird über die Empfänger-Adresse (To/Cc) gegen
 * channel.sender_identifier aufgelöst.
 */
class PostmarkInboundIngestor
{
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
        )];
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

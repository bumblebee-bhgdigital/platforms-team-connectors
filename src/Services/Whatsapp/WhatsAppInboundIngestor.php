<?php

namespace Platform\TeamConnectors\Services\Whatsapp;

use Platform\TeamConnectors\Inbound\InboundContext;
use Platform\TeamConnectors\Models\TeamConnectorChannel;

/**
 * Parst ein WhatsApp-Cloud-API-Webhook-Payload zu InboundContext(en).
 *
 * Ein Webhook kann mehrere Einträge/Nachrichten bündeln → mehrere Kontexte.
 * Der Kanal wird über metadata.phone_number_id gegen channel.sender_identifier
 * aufgelöst. Status-Updates (statuses[]) werden hier ignoriert.
 */
class WhatsAppInboundIngestor
{
    /**
     * @param array $payload WhatsApp-Webhook-JSON
     * @return InboundContext[]
     */
    public function ingest(array $payload): array
    {
        $contexts = [];

        foreach ($payload['entry'] ?? [] as $entry) {
            foreach ($entry['changes'] ?? [] as $change) {
                $value = $change['value'] ?? [];
                $phoneNumberId = $value['metadata']['phone_number_id'] ?? null;
                if (!$phoneNumberId) {
                    continue;
                }

                $channel = $this->resolveChannel((string) $phoneNumberId);
                if (!$channel) {
                    continue;
                }

                foreach ($value['messages'] ?? [] as $message) {
                    $type = $message['type'] ?? 'text';
                    $body = $type === 'text'
                        ? ($message['text']['body'] ?? null)
                        : '[' . $type . ']';

                    $contexts[] = new InboundContext(
                        channelType: 'whatsapp',
                        channelId: "whatsapp:{$channel->id}",
                        externalId: $message['id'] ?? null,
                        from: $message['from'] ?? null,
                        to: (string) $phoneNumberId,
                        subject: null,
                        body: $body,
                        raw: $message + ['_metadata' => $value['metadata'] ?? []],
                    );
                }
            }
        }

        return $contexts;
    }

    protected function resolveChannel(string $phoneNumberId): ?TeamConnectorChannel
    {
        return TeamConnectorChannel::query()
            ->where('type', 'whatsapp')
            ->where('is_active', true)
            ->where('sender_identifier', $phoneNumberId)
            ->first();
    }
}

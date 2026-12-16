<?php

namespace Platform\TeamConnectors\Contracts;

use Platform\TeamConnectors\Models\TeamConnectorChannel;
use Platform\TeamConnectors\Models\TeamConnectorMessage;

/**
 * Ausgehende Capability eines Providers.
 *
 * Jeder Provider (Postmark, WhatsApp …) implementiert das Senden über einen
 * Kanal und protokolliert das Ergebnis als TeamConnectorMessage
 * (direction = outbound). Aufgelöst über die
 * {@see \Platform\TeamConnectors\Services\OutboundChannelRegistry}.
 */
interface OutboundChannelService
{
    /**
     * Provider-Schlüssel, den dieser Service bedient, z. B. "postmark", "whatsapp".
     */
    public function provider(): string;

    /**
     * Sendet eine Nachricht über den Kanal.
     *
     * @param string $to      Empfänger-Identifier (E-Mail / Telefon).
     * @param array  $message Provider-geformter Inhalt (siehe jeweilige Implementierung).
     * @param array  $opt     Zusatzoptionen (sender, cc, reply_to, …).
     */
    public function send(TeamConnectorChannel $channel, string $to, array $message, array $opt = []): TeamConnectorMessage;
}

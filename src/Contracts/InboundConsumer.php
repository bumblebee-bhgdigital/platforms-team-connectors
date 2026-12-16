<?php

namespace Platform\TeamConnectors\Contracts;

use Platform\TeamConnectors\Inbound\InboundContext;

/**
 * Der Empfänger eines angereicherten Inbounds.
 *
 * Ein Kanal ist generisch an einen Konsumenten gebunden (z. B. "helpdesk").
 * Am Ende der Pipeline übergibt der Trigger den fertigen Kontext an den
 * zuständigen Konsumenten, der entscheidet, was zu tun ist (Ticket anlegen,
 * anhängen …). team-connectors kennt die Fachlogik nicht — der Konsument
 * registriert sich über die
 * {@see \Platform\TeamConnectors\Registry\InboundConsumerRegistry}.
 */
interface InboundConsumer
{
    /**
     * Schlüssel, über den eine Kanal-Bindung diesen Konsumenten referenziert,
     * z. B. "helpdesk".
     */
    public function consumerKey(): string;

    /**
     * Verarbeitet den angereicherten Inbound.
     */
    public function handle(InboundContext $context): void;
}

<?php

namespace Platform\TeamConnectors\Contracts;

use Platform\TeamConnectors\Inbound\InboundContext;

/**
 * Ein einzelner Schritt der Inbound-Anreicherung.
 *
 * Enricher schreiben ihre Ergebnisse in den Enrichment-Beutel des Kontexts
 * ({@see InboundContext::set()}). Generische Schritte liegen in team-connectors;
 * modul-/datenspezifische Schritte (z. B. Absender → CRM-Kontakt) werden von
 * anderen Modulen über die
 * {@see \Platform\TeamConnectors\Registry\InboundEnricherRegistry} eingehängt —
 * team-connectors kennt diese Module nicht.
 */
interface InboundEnricher
{
    public function enrich(InboundContext $context): void;
}

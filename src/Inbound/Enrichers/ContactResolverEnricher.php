<?php

namespace Platform\TeamConnectors\Inbound\Enrichers;

use Platform\Core\Services\Comms\ContactResolverRegistry;
use Platform\TeamConnectors\Contracts\InboundEnricher;
use Platform\TeamConnectors\Inbound\InboundContext;

/**
 * Generischer Enricher: löst den Absender über die Core-ContactResolverRegistry
 * zu einem Kontakt auf.
 *
 * Variante a: team-connectors orchestriert, die eigentliche Auflösung „wer ist
 * der Absender" liefert der im Core registrierte Resolver (z. B. der des CRM)
 * über die Naht. Ist keine Registry/kein Resolver vorhanden, ist dies ein
 * No-op.
 */
class ContactResolverEnricher implements InboundEnricher
{
    public function enrich(InboundContext $context): void
    {
        if (!$context->from || !class_exists(ContactResolverRegistry::class)) {
            return;
        }

        $registry = app(ContactResolverRegistry::class);

        $result = $context->channelType === 'email'
            ? $registry->resolveByEmail($context->from)
            : $registry->resolveByPhone($context->from);

        if (!$result) {
            return;
        }

        $context->set('contact', [
            'type' => $result['type'] ?? null,
            'id' => isset($result['id']) ? (int) $result['id'] : null,
            'display_name' => $result['display_name'] ?? null,
        ]);
    }
}

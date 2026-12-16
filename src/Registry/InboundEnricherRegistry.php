<?php

namespace Platform\TeamConnectors\Registry;

use Illuminate\Support\Facades\Log;
use Platform\TeamConnectors\Contracts\InboundEnricher;
use Platform\TeamConnectors\Inbound\InboundContext;

/**
 * Sammelt die Inbound-Enricher und führt sie der Reihe nach aus.
 *
 * Reihenfolge über eine Priorität (hoch zuerst). Als Singleton gebunden.
 * Ein Fehler in einem einzelnen Enricher bricht die Kette NICHT ab — der
 * Inbound soll den Konsumenten auch dann erreichen, wenn eine Anreicherung
 * scheitert.
 */
class InboundEnricherRegistry
{
    /** @var array<array{class:class-string<InboundEnricher>,priority:int}> */
    protected array $enrichers = [];

    /**
     * @param class-string<InboundEnricher> $enricherClass
     * @param int                           $priority Höher = früher
     */
    public function add(string $enricherClass, int $priority = 0): void
    {
        $this->enrichers[] = ['class' => $enricherClass, 'priority' => $priority];
    }

    /**
     * Alle registrierten Enricher-Klassen, nach Priorität sortiert (hoch zuerst).
     *
     * @return array<class-string<InboundEnricher>>
     */
    public function all(): array
    {
        $sorted = $this->enrichers;
        usort($sorted, fn ($a, $b) => $b['priority'] <=> $a['priority']);

        return array_map(fn ($e) => $e['class'], $sorted);
    }

    /**
     * Führt alle Enricher gegen den Kontext aus.
     */
    public function run(InboundContext $context): void
    {
        foreach ($this->all() as $cls) {
            if (!class_exists($cls)) {
                continue;
            }

            $enricher = app($cls);
            if (!$enricher instanceof InboundEnricher) {
                continue;
            }

            try {
                $enricher->enrich($context);
            } catch (\Throwable $e) {
                Log::warning('TeamConnectors: Inbound-Enricher fehlgeschlagen', [
                    'enricher' => $cls,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }
}

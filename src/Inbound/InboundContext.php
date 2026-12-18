<?php

namespace Platform\TeamConnectors\Inbound;

use Platform\TeamConnectors\Models\TeamConnectorThread;

/**
 * Das Objekt, das durch die Inbound-Pipeline wandert.
 *
 * Fluss: Ingest (normalisieren) → Bindung auflösen ({@see bindTo()})
 * → Enrichment ({@see \Platform\TeamConnectors\Registry\InboundEnricherRegistry})
 * → Trigger ({@see \Platform\TeamConnectors\Registry\InboundConsumerRegistry}).
 *
 * Die Identitätsfelder stehen fest (readonly); Enricher schreiben ihre
 * Ergebnisse in den frei befüllbaren Beutel ({@see set()}).
 */
class InboundContext
{
    /** @var array<string,mixed> frei befüllbarer Enrichment-Beutel */
    protected array $enrichment = [];

    // Thread-/Korrelations-Infos (in Schritt 2 gesetzt):
    public ?int $threadId = null;
    public ?string $threadToken = null;
    public bool $isNewThread = false;

    /**
     * @param string      $channelType Wert eines {@see \Platform\TeamConnectors\Enum\ChannelType}, z. B. "email"
     * @param string      $channelId   Kanal-Instanz-ID, z. B. "email:12"
     * @param string|null $externalId  Provider-Message-ID (für Idempotenz/Dedup)
     * @param string|null $from        Absender-Identifier (E-Mail/Telefon)
     * @param string|null $to          Empfänger-Identifier (unser Kanal)
     * @param array       $raw         rohes Provider-Payload
     */
    public function __construct(
        public readonly string $channelType,
        public readonly string $channelId,
        public readonly ?string $externalId = null,
        public readonly ?string $from = null,
        public readonly ?string $to = null,
        public readonly ?string $subject = null,
        public readonly ?string $body = null,
        public array $raw = [],
        // Token-Kandidat aus dem Provider-Payload (E-Mail: Header/Body-Marker),
        // den die Threading-Schicht zur Korrelation nutzt:
        public ?string $tokenCandidate = null,
        // Bindung (wird in Schritt 2 gesetzt):
        public ?string $consumerKey = null,
        public ?string $contextType = null,
        public ?int $contextId = null,
    ) {
    }

    /** Hängt den aufgelösten Thread an den Kontext (für Konsumenten). */
    public function attachThread(TeamConnectorThread $thread, bool $isNew): void
    {
        $this->threadId = $thread->id;
        $this->threadToken = $thread->token;
        $this->isNewThread = $isNew;
    }

    public function set(string $key, mixed $value): void
    {
        $this->enrichment[$key] = $value;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->enrichment[$key] ?? $default;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->enrichment);
    }

    /** @return array<string,mixed> */
    public function enrichment(): array
    {
        return $this->enrichment;
    }

    /**
     * Bindet den Inbound an einen Konsumenten (z. B. "helpdesk") und optional
     * an ein konkretes Objekt (contextType/contextId).
     */
    public function bindTo(string $consumerKey, ?string $contextType = null, ?int $contextId = null): void
    {
        $this->consumerKey = $consumerKey;
        $this->contextType = $contextType;
        $this->contextId = $contextId;
    }

    public function isBound(): bool
    {
        return $this->consumerKey !== null;
    }
}

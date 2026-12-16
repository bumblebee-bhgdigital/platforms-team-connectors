<?php

namespace Platform\TeamConnectors\Registry;

use Platform\TeamConnectors\Contracts\InboundConsumer;
use Platform\TeamConnectors\Inbound\InboundContext;

/**
 * Hält die registrierten Inbound-Konsumenten je Schlüssel und übergibt ihnen
 * den angereicherten Inbound (Trigger-Schritt der Pipeline).
 *
 * Als Singleton gebunden. team-connectors kennt die Konsumenten nicht — sie
 * hängen sich über {@see register()} ein.
 */
class InboundConsumerRegistry
{
    /** @var array<string, class-string<InboundConsumer>> consumerKey => Klasse */
    protected array $consumers = [];

    /**
     * @param class-string<InboundConsumer> $consumerClass
     */
    public function register(string $consumerKey, string $consumerClass): void
    {
        $this->consumers[$consumerKey] = $consumerClass;
    }

    public function has(string $consumerKey): bool
    {
        return isset($this->consumers[$consumerKey]);
    }

    /** @return string[] */
    public function keys(): array
    {
        return array_keys($this->consumers);
    }

    public function resolve(string $consumerKey): ?InboundConsumer
    {
        $cls = $this->consumers[$consumerKey] ?? null;
        if (!$cls || !class_exists($cls)) {
            return null;
        }

        $consumer = app($cls);

        return $consumer instanceof InboundConsumer ? $consumer : null;
    }

    /**
     * Übergibt den angereicherten Inbound an den gebundenen Konsumenten.
     *
     * @return bool true, wenn ein Konsument zuständig war und verarbeitet hat.
     */
    public function dispatch(InboundContext $context): bool
    {
        if (!$context->isBound()) {
            return false;
        }

        $consumer = $this->resolve($context->consumerKey);
        if (!$consumer) {
            return false;
        }

        $consumer->handle($context);

        return true;
    }
}

<?php

namespace Platform\TeamConnectors\Services;

use Platform\TeamConnectors\Contracts\OutboundChannelService;
use Platform\TeamConnectors\Models\TeamConnectorChannel;

/**
 * Löst für einen Kanal den passenden Sende-Service auf (nach provider).
 *
 * Als Singleton gebunden; Provider registrieren sich im ServiceProvider-boot.
 * Entspricht der ConnectorRegistry aus user-connectors, hier team-scoped und
 * auf die Outbound-Capability fokussiert.
 */
class OutboundChannelRegistry
{
    /** @var array<string, class-string<OutboundChannelService>> provider => Klasse */
    protected array $services = [];

    /**
     * @param class-string<OutboundChannelService> $serviceClass
     */
    public function register(string $provider, string $serviceClass): void
    {
        $this->services[$provider] = $serviceClass;
    }

    public function has(string $provider): bool
    {
        return isset($this->services[$provider]);
    }

    /** @return string[] */
    public function providers(): array
    {
        return array_keys($this->services);
    }

    /**
     * @throws \InvalidArgumentException wenn kein Service für den Provider registriert ist.
     */
    public function resolve(string $provider): OutboundChannelService
    {
        if (!isset($this->services[$provider])) {
            throw new \InvalidArgumentException("Kein Outbound-Service für Provider '{$provider}' registriert.");
        }

        return app($this->services[$provider]);
    }

    public function resolveForChannel(TeamConnectorChannel $channel): OutboundChannelService
    {
        return $this->resolve($channel->provider);
    }
}

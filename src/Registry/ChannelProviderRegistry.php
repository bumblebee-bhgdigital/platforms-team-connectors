<?php

namespace Platform\TeamConnectors\Registry;

use Platform\TeamConnectors\Contracts\ChannelProvider;

/**
 * Verwaltung aller Channel-Provider (E-Mail, WhatsApp, …).
 *
 * Provider werden pro Kanal-Typ registriert und bei Bedarf über den Container
 * aufgelöst. Als Singleton im {@see \Platform\TeamConnectors\TeamConnectorsServiceProvider}
 * gebunden — anders als die alte statische Variante aus shared/comms, damit die
 * Registry testbar und ersetzbar bleibt.
 */
class ChannelProviderRegistry
{
    /**
     * @var array<string, class-string<ChannelProvider>>
     */
    protected array $providers = [];

    /**
     * Registriert einen Provider für einen Kanal-Typ.
     *
     * @param class-string<ChannelProvider> $providerClass
     */
    public function addProvider(string $type, string $providerClass): void
    {
        $this->providers[$type] = $providerClass;
    }

    /**
     * Prüft, ob ein Provider für den Typ existiert.
     */
    public function has(string $type): bool
    {
        return isset($this->providers[$type]);
    }

    /**
     * Liefert alle registrierten Kanal-Typen.
     *
     * @return string[]
     */
    public function types(): array
    {
        return array_keys($this->providers);
    }

    /**
     * Legt einen Kanal über den passenden Provider an und gibt die Kanal-ID zurück.
     *
     * @throws \InvalidArgumentException wenn kein Provider für den Typ registriert ist.
     */
    public function create(string $type, array $data): string
    {
        return $this->resolve($type)->createChannel($data);
    }

    /**
     * Löscht einen Kanal über den passenden Provider.
     *
     * @throws \InvalidArgumentException wenn kein Provider für den Typ registriert ist.
     */
    public function delete(string $type, string $channelId): void
    {
        $this->resolve($type)->deleteChannel($channelId);
    }

    /**
     * @throws \InvalidArgumentException
     */
    protected function resolve(string $type): ChannelProvider
    {
        if (!isset($this->providers[$type])) {
            throw new \InvalidArgumentException("Kein Channel-Provider für Typ '{$type}' registriert.");
        }

        return app($this->providers[$type]);
    }
}

<?php

namespace Platform\TeamConnectors\Contracts;

/**
 * Ein Channel-Provider kann Kanal-Instanzen eines bestimmten Typs anlegen
 * und löschen (E-Mail, WhatsApp, …).
 *
 * Ersetzt die frühere `Platform\Comms\Contracts\ChannelProviderInterface`
 * aus shared/comms — team-connectors besitzt diese Naht jetzt selbst.
 * Provider registrieren sich über die
 * {@see \Platform\TeamConnectors\Registry\ChannelProviderRegistry}.
 */
interface ChannelProvider
{
    /**
     * Eindeutiger Kanal-Typ, z. B. "email", "whatsapp".
     *
     * @return string Wert eines {@see \Platform\TeamConnectors\Enum\ChannelType}
     */
    public function getType(): string;

    /**
     * Legt einen neuen Kanal an und gibt dessen ID zurück (z. B. "email:123").
     *
     * @param array $data Provider-spezifische Daten (z. B. team_id, sender_identifier, name, credentials, meta).
     */
    public function createChannel(array $data): string;

    /**
     * Löscht einen Kanal anhand seiner ID (z. B. "email:123").
     */
    public function deleteChannel(string $channelId): void;
}

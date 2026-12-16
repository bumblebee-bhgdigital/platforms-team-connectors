<?php

namespace Platform\TeamConnectors\Enum;

/**
 * Kanal-Typen, die team-connectors kennt.
 *
 * Ein Kanal-Typ beschreibt das Transportmedium (E-Mail, WhatsApp, SMS …),
 * nicht den konkreten Provider. Pro Typ registriert sich ein
 * {@see \Platform\TeamConnectors\Contracts\ChannelProvider} in der
 * {@see \Platform\TeamConnectors\Registry\ChannelProviderRegistry}.
 */
enum ChannelType: string
{
    case Email = 'email';
    case Whatsapp = 'whatsapp';
    case Sms = 'sms';
}

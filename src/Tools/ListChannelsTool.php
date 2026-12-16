<?php

namespace Platform\TeamConnectors\Tools;

use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolResult;
use Platform\TeamConnectors\Models\TeamConnectorChannel;

/**
 * Listet die Kanäle eines Teams inkl. ihrer Bindungen.
 */
class ListChannelsTool extends TeamConnectorTool
{
    public function getName(): string
    {
        return 'team-connectors.channels.list';
    }

    public function getDescription(): string
    {
        return 'Listet die Kanäle des Teams (E-Mail/WhatsApp) mit Absender und Bindung an einen Konsumenten. Nutze channel_id beim Senden.';
    }

    public function getSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'team_id' => ['type' => 'integer', 'description' => 'Optional: Team-ID (sonst aktuelles Team).'],
                'type' => ['type' => 'string', 'description' => 'Optional: Kanal-Typ (email, whatsapp, sms).'],
                'active_only' => ['type' => 'boolean', 'description' => 'Optional: nur aktive Kanäle (Standard false).'],
            ],
        ];
    }

    protected function handle(array $arguments, ToolContext $context): ToolResult
    {
        $teamId = $this->requireTeamId($arguments, $context);

        $query = TeamConnectorChannel::query()->with('bindings')->where('team_id', $teamId);
        if (!empty($arguments['type'])) {
            $query->where('type', (string) $arguments['type']);
        }
        if (!empty($arguments['active_only'])) {
            $query->where('is_active', true);
        }

        $items = $query->orderBy('type')->get()->map(fn (TeamConnectorChannel $c) => [
            'id' => (int) $c->id,
            'type' => $c->type,
            'provider' => $c->provider,
            'name' => $c->name,
            'sender_identifier' => $c->sender_identifier,
            'is_active' => (bool) $c->is_active,
            'bindings' => $c->bindings->map(fn ($b) => [
                'consumer_key' => $b->consumer_key,
                'context_type' => $b->context_type,
                'context_id' => $b->context_id ? (int) $b->context_id : null,
                'is_active' => (bool) $b->is_active,
            ])->all(),
        ])->all();

        return ToolResult::list($items);
    }

    public function getMetadata(): array
    {
        return array_merge(parent::getMetadata(), [
            'category' => 'query',
            'read_only' => true,
            'risk_level' => 'safe',
        ]);
    }
}

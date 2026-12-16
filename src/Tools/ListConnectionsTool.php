<?php

namespace Platform\TeamConnectors\Tools;

use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolResult;
use Platform\TeamConnectors\Models\TeamConnectorProviderConnection;

/**
 * Listet die Provider-Verbindungen eines Teams (Postmark, WhatsApp …).
 */
class ListConnectionsTool extends TeamConnectorTool
{
    public function getName(): string
    {
        return 'team-connectors.connections.list';
    }

    public function getDescription(): string
    {
        return 'Listet die Provider-Verbindungen des Teams (Postmark, WhatsApp). Optional nach provider gefiltert.';
    }

    public function getSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'team_id' => ['type' => 'integer', 'description' => 'Optional: Team-ID (sonst aktuelles Team).'],
                'provider' => ['type' => 'string', 'description' => 'Optional: nur dieser Provider (postmark, whatsapp).'],
            ],
        ];
    }

    protected function handle(array $arguments, ToolContext $context): ToolResult
    {
        $teamId = $this->requireTeamId($arguments, $context);

        $query = TeamConnectorProviderConnection::query()->where('team_id', $teamId);
        if (!empty($arguments['provider'])) {
            $query->where('provider', (string) $arguments['provider']);
        }

        $items = $query->orderBy('provider')->get()->map(fn (TeamConnectorProviderConnection $c) => [
            'id' => (int) $c->id,
            'provider' => $c->provider,
            'name' => $c->name,
            'status' => $c->status,
            'last_tested_at' => $c->last_tested_at?->toIso8601String(),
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

<?php

namespace Platform\TeamConnectors\Tools;

use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolResult;
use Platform\TeamConnectors\Models\TeamConnectorMessage;

/**
 * Listet Nachrichten eines Teams (ein- und ausgehend), neueste zuerst.
 */
class ListMessagesTool extends TeamConnectorTool
{
    public function getName(): string
    {
        return 'team-connectors.messages.list';
    }

    public function getDescription(): string
    {
        return 'Listet Nachrichten des Teams (neueste zuerst). Optional nach channel_id und direction (inbound/outbound) gefiltert.';
    }

    public function getSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'team_id' => ['type' => 'integer', 'description' => 'Optional: Team-ID (sonst aktuelles Team).'],
                'channel_id' => ['type' => 'integer', 'description' => 'Optional: nur dieser Kanal.'],
                'direction' => ['type' => 'string', 'description' => 'Optional: inbound oder outbound.'],
                'limit' => ['type' => 'integer', 'description' => 'Optional: max. Anzahl (Standard 50, max 200).'],
            ],
        ];
    }

    protected function handle(array $arguments, ToolContext $context): ToolResult
    {
        $teamId = $this->requireTeamId($arguments, $context);
        $limit = min(max((int) ($arguments['limit'] ?? 50), 1), 200);

        $query = TeamConnectorMessage::query()->where('team_id', $teamId);
        if (!empty($arguments['channel_id'])) {
            $query->where('channel_id', (int) $arguments['channel_id']);
        }
        if (!empty($arguments['direction'])) {
            $query->where('direction', (string) $arguments['direction']);
        }

        $items = $query->orderByDesc('id')->limit($limit)->get()->map(fn (TeamConnectorMessage $m) => [
            'id' => (int) $m->id,
            'channel_id' => (int) $m->channel_id,
            'direction' => $m->direction,
            'from' => $m->from_identifier,
            'to' => $m->to_identifier,
            'subject' => $m->subject,
            'status' => $m->status,
            'sent_at' => $m->sent_at?->toIso8601String(),
            'received_at' => $m->received_at?->toIso8601String(),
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

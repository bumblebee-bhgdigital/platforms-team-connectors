<?php

namespace Platform\TeamConnectors\Tools;

use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;

/**
 * Gemeinsame Basis aller team-connectors-Tools: Auth-Check, einheitliche
 * Fehler-Codes und Team-Auflösung (konkretes Team, keine Root-Auflösung).
 */
abstract class TeamConnectorTool implements ToolContract, ToolMetadataContract
{
    abstract protected function handle(array $arguments, ToolContext $context): ToolResult;

    final public function execute(array $arguments, ToolContext $context): ToolResult
    {
        if (!$context->user) {
            return ToolResult::error('Benutzer nicht authentifiziert.', 'AUTH_ERROR');
        }

        try {
            return $this->handle($arguments, $context);
        } catch (\InvalidArgumentException $e) {
            return ToolResult::error($e->getMessage(), 'VALIDATION_ERROR');
        } catch (\Throwable $e) {
            report($e);

            return ToolResult::error('Fehler: ' . $e->getMessage(), 'EXECUTION_ERROR');
        }
    }

    /**
     * Konkretes Team aus Argument oder Kontext.
     *
     * @throws \InvalidArgumentException wenn kein Team ermittelbar ist.
     */
    protected function requireTeamId(array $arguments, ToolContext $context): int
    {
        $teamId = (int) ($arguments['team_id'] ?? ($context->team->id ?? 0));
        if ($teamId <= 0) {
            throw new \InvalidArgumentException('Kein Team-Kontext — bitte team_id angeben.');
        }

        return $teamId;
    }

    public function getMetadata(): array
    {
        return [
            'requires_auth' => true,
            'requires_team' => true,
        ];
    }
}

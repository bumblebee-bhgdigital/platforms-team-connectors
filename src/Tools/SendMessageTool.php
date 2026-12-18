<?php

namespace Platform\TeamConnectors\Tools;

use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolResult;
use Platform\TeamConnectors\Models\TeamConnectorChannel;
use Platform\TeamConnectors\Services\OutboundChannelRegistry;

/**
 * Sendet eine Nachricht über einen Team-Kanal.
 *
 * E-Mail (provider=postmark): to, subject, body.
 * WhatsApp (provider=whatsapp): to, body (Text) — oder type=template/interactive
 * mit entsprechendem Objekt.
 */
class SendMessageTool extends TeamConnectorTool
{
    public function getName(): string
    {
        return 'team-connectors.messages.send';
    }

    public function getDescription(): string
    {
        return 'Sendet eine Nachricht über einen Team-Kanal (hole channel_id via team-connectors.channels.list). E-Mail: to+subject+body. WhatsApp: to+body (oder type=template/interactive).';
    }

    public function getSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'team_id' => ['type' => 'integer', 'description' => 'Optional: Team-ID (sonst aktuelles Team).'],
                'channel_id' => ['type' => 'integer', 'description' => 'ERFORDERLICH: Kanal, über den gesendet wird.'],
                'to' => ['type' => 'string', 'description' => 'ERFORDERLICH: Empfänger (E-Mail-Adresse bzw. Telefonnummer).'],
                'subject' => ['type' => 'string', 'description' => 'E-Mail: Betreff.'],
                'body' => ['type' => 'string', 'description' => 'Nachrichtentext (E-Mail-Body bzw. WhatsApp-Text).'],
                'type' => ['type' => 'string', 'description' => 'WhatsApp: text (Standard), template oder interactive.'],
                'template' => ['type' => 'object', 'description' => 'WhatsApp type=template: Meta-Template-Objekt.'],
                'interactive' => ['type' => 'object', 'description' => 'WhatsApp type=interactive: Meta-Interactive-Objekt.'],
                'cc' => ['type' => 'string', 'description' => 'E-Mail: CC.'],
                'bcc' => ['type' => 'string', 'description' => 'E-Mail: BCC.'],
                'reply_to' => ['type' => 'string', 'description' => 'E-Mail: Reply-To.'],
                'thread_token' => ['type' => 'string', 'description' => 'Optional: in einen bestehenden Thread antworten (Token aus einer früheren Nachricht). Ohne Angabe beginnt ein neuer Thread.'],
            ],
            'required' => ['channel_id', 'to'],
        ];
    }

    protected function handle(array $arguments, ToolContext $context): ToolResult
    {
        $teamId = $this->requireTeamId($arguments, $context);

        $channelId = (int) ($arguments['channel_id'] ?? 0);
        if ($channelId <= 0) {
            throw new \InvalidArgumentException('channel_id ist erforderlich.');
        }

        $to = trim((string) ($arguments['to'] ?? ''));
        if ($to === '') {
            throw new \InvalidArgumentException('to ist erforderlich.');
        }

        $channel = TeamConnectorChannel::query()
            ->where('team_id', $teamId)
            ->whereKey($channelId)
            ->first();
        if (!$channel) {
            return ToolResult::error('Kanal nicht gefunden (team-connectors.channels.list).', 'NOT_FOUND');
        }

        [$message, $opt] = $this->buildMessage($channel, $arguments);
        $opt['sender'] = $context->user;
        if (!empty($arguments['thread_token'])) {
            $opt['thread_token'] = (string) $arguments['thread_token'];
        }

        $service = app(OutboundChannelRegistry::class)->resolveForChannel($channel);
        $sent = $service->send($channel, $to, $message, $opt);

        return ToolResult::success([
            'message' => 'Nachricht gesendet.',
            'message_id' => (int) $sent->id,
            'external_id' => $sent->external_id,
            'channel_id' => (int) $channel->id,
            'provider' => $channel->provider,
            'thread_id' => $sent->thread_id ? (int) $sent->thread_id : null,
            'thread_token' => $sent->meta['thread_token'] ?? null,
        ]);
    }

    /**
     * @return array{0: array<string,mixed>, 1: array<string,mixed>} [message, opt]
     */
    protected function buildMessage(TeamConnectorChannel $channel, array $arguments): array
    {
        if ($channel->type === 'whatsapp') {
            $message = [
                'type' => (string) ($arguments['type'] ?? 'text'),
                'text' => $arguments['body'] ?? null,
                'template' => $arguments['template'] ?? null,
                'interactive' => $arguments['interactive'] ?? null,
            ];

            return [$message, []];
        }

        // E-Mail (Standard)
        $body = (string) ($arguments['body'] ?? '');
        $escaped = htmlspecialchars($body, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $html = '<div style="font-family: ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, Helvetica, Arial, sans-serif; font-size: 14px; color: #111;">'
            . nl2br($escaped)
            . '</div>';

        $message = [
            'subject' => (string) ($arguments['subject'] ?? ''),
            'html' => $html,
            'text' => $body,
        ];

        $opt = array_filter([
            'cc' => $arguments['cc'] ?? null,
            'bcc' => $arguments['bcc'] ?? null,
            'reply_to' => $arguments['reply_to'] ?? null,
        ], fn ($v) => $v !== null && $v !== '');

        return [$message, $opt];
    }

    public function getMetadata(): array
    {
        return array_merge(parent::getMetadata(), [
            'category' => 'action',
            'read_only' => false,
            'side_effects' => ['creates'],
            'risk_level' => 'write',
        ]);
    }
}

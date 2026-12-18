<?php

namespace Platform\TeamConnectors\Services;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Platform\Core\Models\User;
use Platform\TeamConnectors\Models\TeamConnectorChannel;
use Platform\TeamConnectors\Models\TeamConnectorChannelShare;

/**
 * Kanal-Sharing nach dem Wildcard-Konzept (Idee aus integrations, hier nativ
 * auf Kanal-Ebene). Binär: der Owner verwaltet, Freigegebene dürfen nutzen —
 * keine Rollen-Abstufung.
 *
 * Wildcard-Logik eines Share:
 *   user_id NULL → alle User   | sonst nur dieser User
 *   team_id NULL → alle Teams  | sonst nur dieses Team
 */
class ChannelSharingService
{
    /** Darf $user den Kanal nutzen? (Owner oder passende Freigabe) */
    public function canUse(User $user, TeamConnectorChannel $channel, ?int $teamId = null): bool
    {
        if ($channel->isOwner($user)) {
            return true;
        }

        return $channel->shares()
            ->where(fn (Builder $q) => $q->whereNull('user_id')->orWhere('user_id', $user->id))
            ->where(function (Builder $q) use ($teamId) {
                $q->whereNull('team_id');
                if ($teamId !== null) {
                    $q->orWhere('team_id', $teamId);
                }
            })
            ->exists();
    }

    /** Verwalten (Freigaben, Bearbeiten, Löschen) darf nur der Owner. */
    public function canManage(User $user, TeamConnectorChannel $channel): bool
    {
        return $channel->isOwner($user);
    }

    /**
     * Schränkt eine Kanal-Query auf das ein, was $user im Team $teamId sehen darf:
     * eigene Kanäle (als Owner) ODER per passender Freigabe.
     */
    public function visibleTo(Builder $query, User $user, int $teamId): Builder
    {
        return $query->where(function (Builder $q) use ($user, $teamId) {
            $q->where('created_by_user_id', $user->id)
                ->orWhereHas('shares', function (Builder $s) use ($user, $teamId) {
                    $s->where(fn (Builder $u) => $u->whereNull('user_id')->orWhere('user_id', $user->id))
                        ->where(fn (Builder $t) => $t->whereNull('team_id')->orWhere('team_id', $teamId));
                });
        });
    }

    public function createShare(
        User $actor,
        TeamConnectorChannel $channel,
        ?int $teamId,
        ?int $userId,
    ): TeamConnectorChannelShare {
        $this->assertCanManage($actor, $channel);

        if ($userId !== null && (int) $userId === (int) $channel->created_by_user_id) {
            throw new \InvalidArgumentException('Der Owner braucht keine Freigabe – er hat bereits vollen Zugriff.');
        }

        $share = TeamConnectorChannelShare::query()->updateOrCreate(
            ['channel_id' => $channel->id, 'team_id' => $teamId, 'user_id' => $userId],
            ['created_by_user_id' => $actor->id],
        );

        $this->refreshVisibility($channel);

        return $share->load(['team', 'user']);
    }

    public function deleteShare(User $actor, TeamConnectorChannel $channel, int $shareId): void
    {
        $this->assertCanManage($actor, $channel);

        $channel->shares()->whereKey($shareId)->delete();

        $this->refreshVisibility($channel);
    }

    /** Menschenlesbare Beschreibung eines Share. */
    public function describe(TeamConnectorChannelShare $share): string
    {
        if ($share->isPublic()) {
            return 'Alle · öffentlich';
        }

        if ($share->isAllUsers()) {
            $team = $share->team?->name;

            return $team ? 'Ganzes Team · ' . $team : 'Ganzes Team';
        }

        return $share->user?->name
            ?: $share->user?->email
            ?: 'User #' . $share->user_id;
    }

    /**
     * Hält das denormalisierte visibility-Feld aktuell (für Badges/Filter):
     * private (keine Freigabe) | team (Ganzes-Team-Freigabe) | shared (einzelne).
     */
    protected function refreshVisibility(TeamConnectorChannel $channel): void
    {
        $shares = $channel->shares()->get();

        $visibility = 'private';
        if ($shares->contains(fn (TeamConnectorChannelShare $s) => $s->user_id === null)) {
            $visibility = 'team';
        } elseif ($shares->isNotEmpty()) {
            $visibility = 'shared';
        }

        $channel->forceFill(['visibility' => $visibility])->save();
    }

    protected function assertCanManage(User $user, TeamConnectorChannel $channel): void
    {
        if (!$this->canManage($user, $channel)) {
            throw new AuthorizationException('Nur der Owner darf Freigaben verwalten.');
        }
    }
}

<?php

namespace Platform\TeamConnectors\Contracts;

/**
 * Stellt dar, woran ein Kanal bzw. ein Thread gebunden ist.
 *
 * Die Bindung selbst ist generisch (ein Kanal gehört z. B. einem Helpdesk,
 * einem Recruiting-Posting …). team-connectors kennt diese Konsumenten nicht —
 * stattdessen liefert der jeweilige Konsument einen ContextPresenter, der aus
 * (Typ, ID) eine anzeigbare Form macht.
 *
 * Ersetzt die frühere `Platform\Comms\Contracts\ContextPresenterInterface`
 * aus shared/comms.
 */
interface ContextPresenter
{
    /**
     * @param string $contextType Bindungs-Typ (z. B. "helpdesk_ticket", "rec_posting")
     * @param int    $contextId   ID des gebundenen Objekts
     *
     * @return array{title:string,subtitle?:string,url?:string}|null
     *         null, wenn dieser Presenter für den Typ nicht zuständig ist.
     */
    public function present(string $contextType, int $contextId): ?array;
}

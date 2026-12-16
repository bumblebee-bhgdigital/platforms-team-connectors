<?php

namespace Platform\TeamConnectors\Registry;

use Platform\TeamConnectors\Contracts\ContextPresenter;

/**
 * Sammelt die ContextPresenter der Konsumenten und löst eine Bindung
 * (Typ + ID) in eine anzeigbare Form auf.
 *
 * Fragt die Presenter der Reihe nach; der erste nicht-leere Treffer gewinnt.
 * Als Singleton gebunden. Ersetzt die statische
 * `Platform\Comms\Registry\ContextPresenterRegistry` aus shared/comms.
 */
class ContextPresenterRegistry
{
    /** @var array<class-string<ContextPresenter>> */
    protected array $presenters = [];

    /**
     * @param class-string<ContextPresenter> $presenterClass
     */
    public function add(string $presenterClass): void
    {
        if (!in_array($presenterClass, $this->presenters, true)) {
            $this->presenters[] = $presenterClass;
        }
    }

    /**
     * @return array{title:string,subtitle?:string,url?:string}|null
     */
    public function present(string $contextType, int $contextId): ?array
    {
        foreach ($this->presenters as $cls) {
            if (!class_exists($cls)) {
                continue;
            }

            $presenter = app($cls);
            if (!$presenter instanceof ContextPresenter) {
                continue;
            }

            $result = $presenter->present($contextType, $contextId);
            if ($result) {
                return $result;
            }
        }

        return null;
    }
}

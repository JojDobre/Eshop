<?php

namespace App\Core\Setup;

use Throwable;

/**
 * Kontrolný zoznam „Spustenie obchodu“ na nástenke. Kroky pridáva jadro aj moduly (napr. Doprava, Platby),
 * takže vypnutý modul svoj krok nepridá.
 */
class SetupChecklist
{
    /** @var array<string, SetupStep> */
    private array $steps = [];

    public function register(SetupStep $step): void
    {
        $this->steps[$step->key] = $step;
    }

    /**
     * Kroky v poradí s vyhodnoteným stavom. Chyba pri zisťovaní (napr. chýbajúca tabuľka) = krok nie je hotový.
     *
     * @return list<array{key: string, label: string, help: string, done: bool, url: ?string, action: string}>
     */
    public function steps(): array
    {
        $steps = $this->steps;
        uasort($steps, fn (SetupStep $a, SetupStep $b) => [$a->sort, $a->key] <=> [$b->sort, $b->key]);

        return array_values(array_map(function (SetupStep $step): array {
            try {
                $done = (bool) ($step->isDone)();
            } catch (Throwable) {
                $done = false;
            }

            try {
                $url = ($step->url)();
            } catch (Throwable) {
                $url = null;
            }

            return [
                'key' => $step->key,
                'label' => ($step->label)(),
                'help' => ($step->help)(),
                'done' => $done,
                'url' => $url,
                'action' => $step->action ? ($step->action)() : __('admin.setup.go'),
            ];
        }, $steps));
    }

    public function isComplete(): bool
    {
        foreach ($this->steps() as $step) {
            if (! $step['done']) {
                return false;
            }
        }

        return true;
    }
}

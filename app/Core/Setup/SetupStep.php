<?php

namespace App\Core\Setup;

use Closure;

/**
 * Jeden krok kontrolného zoznamu „Spustenie obchodu“. Či je hotový, sa zisťuje z dát (nič sa neodkliká ručne).
 */
final readonly class SetupStep
{
    /**
     * @param  Closure(): string  $label  Čo treba urobiť.
     * @param  Closure(): string  $help  Prečo a ako (jedna veta).
     * @param  Closure(): bool  $isDone
     * @param  Closure(): ?string  $url  Kam kliknúť; null = bez tlačidla (napr. chýba oprávnenie).
     * @param  (Closure(): string)|null  $action  Text tlačidla; null = „Nastaviť“.
     */
    public function __construct(
        public string $key,
        public Closure $label,
        public Closure $help,
        public Closure $isDone,
        public Closure $url,
        public int $sort = 50,
        public ?Closure $action = null,
    ) {}
}

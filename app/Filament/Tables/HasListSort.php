<?php

namespace App\Filament\Tables;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;

/**
 * Triedenie zoznamu tlačidlom vpravo v lište tabuľky (napr. „Najnovšie“), ako vo finálnom návrhu.
 *
 * Stránka zoznamu definuje statickú metódu listSorts(); prvá možnosť je predvolená. Kliknutie na hlavičku
 * stĺpca triedenie tlačidla zruší a zoznam sa zoradí podľa stĺpca.
 */
trait HasListSort
{
    #[Url(as: 'order', except: '')]
    public string $listSort = '';

    /**
     * Možnosti triedenia: kľúč => [label, column, direction] alebo [label, query: Closure(Builder, string)].
     *
     * @return array<string, array{label: string, column?: string, direction?: string, query?: Closure}>
     */
    abstract public static function listSorts(): array;

    public function setListSort(string $key): void
    {
        if (! array_key_exists($key, static::listSorts())) {
            return;
        }

        // Predvolená možnosť sa do adresy nezapisuje.
        $this->listSort = $key === array_key_first(static::listSorts()) ? '' : $key;
        $this->tableSort = null;
        $this->resetPage();
    }

    /** Aktuálna možnosť triedenia (null, keď je zoradené podľa stĺpca kliknutím na hlavičku). */
    public function currentListSort(): ?string
    {
        if (filled($this->tableSort)) {
            return null;
        }

        $sorts = static::listSorts();

        return array_key_exists($this->listSort, $sorts) ? $this->listSort : array_key_first($sorts);
    }

    protected function applySortingToTableQuery(Builder $query): Builder
    {
        $key = $this->currentListSort();
        $sort = $key === null ? null : static::listSorts()[$key];

        if ($sort === null) {
            return parent::applySortingToTableQuery($query);
        }

        if (isset($sort['query'])) {
            ($sort['query'])($query);
        } else {
            $query->orderBy($sort['column'], $sort['direction'] ?? 'asc');
        }

        // Rovnaké hodnoty (napr. čas vytvorenia) zoradí stabilne podľa kľúča.
        return $query->orderBy($query->getModel()->getQualifiedKeyName(), ($sort['direction'] ?? 'asc') === 'desc' ? 'desc' : 'asc');
    }
}

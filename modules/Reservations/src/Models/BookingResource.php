<?php

namespace Modules\Reservations\Models;

use App\Core\Content\HasTranslationsColumn;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Zamestnanec alebo miestnosť. Rozvrh: {deň 1–7: [[„09:00“, „12:00“], [„13:00“, „17:00“]]}.
 *
 * @property int $id
 * @property string $name
 * @property array<string, array<string, string>>|null $translations
 * @property string $type staff, room
 * @property array<string, list<array{0: string, 1: string}>>|null $schedule
 * @property bool $is_active
 */
class BookingResource extends Model
{
    use HasTranslationsColumn;

    protected $guarded = [];

    protected $attributes = ['type' => 'staff', 'is_active' => true, 'position' => 0];

    protected function casts(): array
    {
        return ['schedule' => 'array', 'is_active' => 'boolean', 'translations' => 'array'];
    }

    /**
     * @return BelongsToMany<BookingService, $this>
     */
    public function services(): BelongsToMany
    {
        return $this->belongsToMany(BookingService::class, 'booking_resource_service');
    }

    /**
     * Pracovné úseky v daný deň v týždni (1 = pondelok).
     *
     * @return list<array{0: string, 1: string}>
     */
    public function hoursFor(int $isoDay): array
    {
        return array_values(array_filter((array) ($this->schedule[(string) $isoDay] ?? []), fn ($range) => is_array($range) && count($range) === 2 && $range[0] < $range[1]));
    }

    /** Farby zamestnancov a miestností v kalendári a zoznamoch (podľa poradia). */
    public const PALETTE = ['#4f46e5', '#db2777', '#16a34a', '#ea580c', '#0891b2', '#7c3aed', '#ca8a04'];

    /**
     * @return array<int, string> [id => farba]
     */
    public static function colors(): array
    {
        return static::query()->orderBy('position')->pluck('id')->values()
            ->mapWithKeys(fn (int $id, int $i) => [$id => self::PALETTE[$i % count(self::PALETTE)]])->all();
    }
}

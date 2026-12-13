<?php

namespace Modules\Accounting\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Záznam o stiahnutom účtovnom exporte (formát, obdobie, druhy dokladov).
 *
 * @property int $id
 * @property string $format
 * @property Carbon $from_date
 * @property Carbon $to_date
 * @property list<string> $documents
 * @property int|null $user_id
 * @property Carbon $created_at
 */
class AccountingExport extends Model
{
    /** Koľko posledných exportov si obchod pamätá. */
    public const KEEP = 10;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['from_date' => 'date', 'to_date' => 'date', 'documents' => 'array'];
    }

    /** Zapíše stiahnutie a staršie záznamy nad limit odstráni. */
    public static function record(string $format, Carbon $from, Carbon $to, array $documents): self
    {
        $export = static::query()->create([
            'format' => $format,
            'from_date' => $from->toDateString(),
            'to_date' => $to->toDateString(),
            'documents' => array_values($documents),
            'user_id' => auth()->id(),
        ]);

        $keep = static::query()->latest('id')->limit(self::KEEP)->pluck('id');
        static::query()->whereNotIn('id', $keep)->delete();

        return $export;
    }
}

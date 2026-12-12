<?php

namespace Modules\Catalog\Models;

use App\Core\Content\HasContentTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Výrobca produktu (údaje vyžadované nariadením GPSR).
 *
 * @property int $id
 * @property string $name
 * @property string|null $address
 * @property string|null $email
 * @property string|null $website
 * @property string|null $eu_responsible_person
 * @property string|null $safety_info
 * @property int $position
 */
class Manufacturer extends Model
{
    use HasContentTranslations;

    protected $guarded = [];

    /** @var list<string> */
    public array $translatable = ['safety_info'];

    protected static function booted(): void
    {
        // Nový výrobca na koniec poradia.
        static::creating(function (Manufacturer $manufacturer): void {
            if ((int) $manufacturer->position === 0) {
                $manufacturer->position = (int) static::query()->max('position') + 1;
            }
        });
    }

    /**
     * @return HasMany<Product, $this>
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}

<?php

namespace Modules\Catalog\Models;

use App\Core\Content\HasContentTranslations;
use App\Core\Content\HasLocalizedSlug;
use App\Core\Content\LocalizedUrls;
use App\Core\Markets\MarketContext;
use App\Core\Pricing\PriceContext;
use App\Core\Support\Currencies;
use App\Core\Support\CurrencyContext;
use App\Models\CustomerGroup;
use App\Models\Market;
use App\Settings\CatalogSettings;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\Blog\Models\Post;
use Modules\Catalog\CatalogFeatures;
use Modules\Catalog\CustomFields\CustomField;
use Modules\Catalog\CustomFields\CustomFieldValue;
use Modules\Catalog\StockLots;
use Modules\Catalog\StockService;
use Modules\Tax\Models\TaxRate;
use Modules\Tax\TaxCalculator;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string|null $sku
 * @property string|null $short_description
 * @property string|null $description
 * @property list<string>|null $images
 * @property bool $track_stock
 * @property int $stock_quantity
 * @property int|null $weight
 * @property bool $is_visible
 * @property string|null $search_text
 * @property string|null $meta_title
 * @property string|null $meta_description
 * @property-read Collection<int, ProductPrice> $prices
 * @property-read Collection<int, Category> $categories
 */
class Product extends Model
{
    use HasContentTranslations, HasLocalizedSlug;

    protected $guarded = [];

    /** Štítky a stav dostupnosti sa zobrazujú pri každom produkte – načítajú sa naraz pre celý zoznam. */
    protected $with = ['labels', 'availabilityStatus'];

    /** @var list<string> */
    public array $translatable = ['name', 'slug', 'short_description', 'description', 'safety_info', 'meta_title', 'meta_description'];

    /** Zmeny skladu cez StockService sa zapisujú samy, priame úpravy (formulár) sa zapíšu ako „edit". */
    private static bool $loggingStock = true;

    protected $attributes = [
        'track_stock' => true,
        'stock_quantity' => 0,
        'is_visible' => true,
    ];

    protected function casts(): array
    {
        return [
            'is_gift_voucher' => 'boolean',
            'images' => 'array',
            // Obal pre evidenciu EPR (stĺpec pridáva modul EPR).
            'packaging' => 'array',
            'track_stock' => 'boolean',
            'stock_quantity' => 'integer',
            'weight' => 'integer',
            'unit_amount' => 'decimal:4',
            'is_bundle' => 'boolean',
            'is_digital' => 'boolean',
            'preorder_enabled' => 'boolean',
            'preorder_available_at' => 'date',
            'preorder_limit' => 'integer',
            'is_visible' => 'boolean',
            'low_stock_threshold' => 'integer',
            'min_quantity' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Product $product): void {
            $product->search_text = static::normalizeForSearch(implode(' ', array_filter([
                ...array_values($product->getTranslations('name')),
                $product->sku,
                ...array_values($product->getTranslations('short_description')),
            ])));
        });

        // Priama zmena množstva (napr. vo formulári administrácie) sa tiež zapíše do histórie skladu.
        static::updated(function (Product $product): void {
            if (self::$loggingStock && $product->track_stock && $product->wasChanged('stock_quantity')) {
                $delta = $product->stock_quantity - (int) $product->getOriginal('stock_quantity');
                app(StockService::class)->record($product, $delta, StockMovement::EDIT);
            }
        });
    }

    /**
     * Vykoná zmenu skladu bez automatického zápisu (zapisuje ju volajúci, napr. StockService).
     */
    public static function withoutStockLogging(Closure $callback): mixed
    {
        $previous = self::$loggingStock;
        self::$loggingStock = false;

        try {
            return $callback();
        } finally {
            self::$loggingStock = $previous;
        }
    }

    /**
     * @return BelongsTo<TaxRate, $this>
     */
    public function taxRate(): BelongsTo
    {
        return $this->belongsTo(TaxRate::class);
    }

    /**
     * @return BelongsTo<Manufacturer, $this>
     */
    public function manufacturer(): BelongsTo
    {
        return $this->belongsTo(Manufacturer::class);
    }

    /**
     * @return HasMany<StockMovement, $this>
     */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class)->latest('id');
    }

    /**
     * Sadzba DPH produktu v percentách (sadzba produktu, inak predvolená sadzba obchodu).
     */
    public function vatRate(): float
    {
        if ($this->tax_rate_id !== null) {
            return (float) ($this->taxRate?->rate ?? 0);
        }

        return self::defaultVatRate();
    }

    /**
     * Predvolená sadzba DPH (načíta sa raz za požiadavku).
     */
    public static function defaultVatRate(): float
    {
        return once(fn () => (float) (TaxRate::default()?->rate ?? 0));
    }

    /**
     * @return HasMany<ProductPrice, $this>
     */
    public function prices(): HasMany
    {
        return $this->hasMany(ProductPrice::class)->whereNull('product_variant_id');
    }

    /**
     * Vlastné ceny produktu na trhoch (bez cien variantov).
     *
     * @return HasMany<MarketPrice, $this>
     */
    public function marketPrices(): HasMany
    {
        return $this->hasMany(MarketPrice::class)->whereNull('product_variant_id');
    }

    /**
     * Všetky ceny na trhoch vrátane variantov (správa v administrácii).
     *
     * @return HasMany<MarketPrice, $this>
     */
    public function allMarketPrices(): HasMany
    {
        return $this->hasMany(MarketPrice::class);
    }

    /**
     * Strážny pes: zákazníci čakajúci na naskladnenie.
     *
     * @return HasMany<StockAlert, $this>
     */
    public function stockAlerts(): HasMany
    {
        return $this->hasMany(StockAlert::class);
    }

    /**
     * Trhy, na ktorých sa produkt nepredáva.
     *
     * @return BelongsToMany<Market, $this>
     */
    public function hiddenMarkets(): BelongsToMany
    {
        return $this->belongsToMany(Market::class, 'market_hidden_products');
    }

    /** Predáva sa produkt na trhu? (bez trhu vždy) */
    public function isSoldInMarket(?Market $market = null): bool
    {
        $market ??= app(MarketContext::class)->current();

        return $market === null || ! $this->hiddenMarkets->contains('id', $market->id);
    }

    /**
     * Vlastná cena produktu na trhu (iba v aktuálnej mene trhu).
     */
    public function marketPriceFor(Market $market): ?MarketPrice
    {
        return $this->marketPrices->first(fn (MarketPrice $price) => $price->market_id === $market->id && $price->currency === $market->currency);
    }

    /**
     * Uloží vlastnú cenu na trhu (null = cena podľa bežnej ceny a úpravy trhu).
     */
    public function setMarketPrice(Market $market, ?int $amount, ?int $compareAt = null): void
    {
        $query = MarketPrice::query()->where('product_id', $this->id)->whereNull('product_variant_id')->where('market_id', $market->id);

        if ($amount === null) {
            $query->delete();
            $this->unsetRelation('marketPrices');

            return;
        }

        MarketPrice::query()->updateOrCreate(
            ['product_id' => $this->id, 'product_variant_id' => null, 'market_id' => $market->id],
            ['currency' => $market->currency, 'amount' => $amount, 'compare_at_amount' => $compareAt],
        );
        $this->unsetRelation('marketPrices');
    }

    /**
     * @return HasMany<CustomFieldValue, $this>
     */
    public function customFieldValues(): HasMany
    {
        return $this->hasMany(CustomFieldValue::class, 'entity_id')
            ->where('entity_type', CustomField::PRODUCT);
    }

    /**
     * Parametre na zobrazenie zákazníkovi: [názov => hodnota].
     *
     * @return array<string, string>
     */
    public function visibleParameters(string $display = 'parameters'): array
    {
        $this->loadMissing('customFieldValues.field');

        return $this->customFieldValues
            // Pole sa zobrazí v parametroch, alebo zvýraznene pod stavom skladu (display = under_stock).
            ->filter(fn ($value) => $value->field !== null && $value->field->is_visible && ($value->field->display ?? 'parameters') === $display)
            ->sortBy(fn ($value) => [$value->field->position, $value->field->id])
            ->mapWithKeys(fn ($value) => [$value->field->name => $value->field->display($value->valueIn())])
            ->filter(fn ($display) => $display !== null)
            ->all();
    }

    /**
     * @return HasMany<ProductOption, $this>
     */
    public function options(): HasMany
    {
        return $this->hasMany(ProductOption::class)->orderBy('position')->orderBy('id');
    }

    /**
     * @return HasMany<ProductVariant, $this>
     */
    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('position')->orderBy('id');
    }

    /**
     * Má produkt varianty? (Vtedy si zákazník musí vybrať variant a sklad sa sleduje pri variantoch.)
     */
    public function hasVariants(): bool
    {
        return $this->relationLoaded('variants') ? $this->variants->isNotEmpty() : $this->variants()->exists();
    }

    /**
     * Najnižšia cena produktu alebo jeho aktívnych variantov (pre „od X €" vo výpise).
     */
    public function priceFrom(?string $currency = null): ?int
    {
        $prices = [$this->priceIn($currency)];

        if ($this->hasVariants()) {
            $variants = $this->variants->where('is_active', true);
            $variants->loadMissing('prices');
            $prices = $variants->map(fn (ProductVariant $variant) => $variant->setRelation('product', $this)->priceIn($currency))->all();
        }

        $prices = array_filter($prices, fn ($price) => $price !== null);

        return $prices === [] ? null : min($prices);
    }

    /**
     * Majú varianty rôzne ceny?
     */
    public function hasVaryingPrices(?string $currency = null): bool
    {
        if (! $this->hasVariants()) {
            return false;
        }

        return $this->variants->where('is_active', true)
            ->map(fn (ProductVariant $variant) => $variant->setRelation('product', $this)->priceIn($currency))
            ->unique()->count() > 1;
    }

    /**
     * @return BelongsToMany<ProductLabel, $this>
     */
    public function labels(): BelongsToMany
    {
        return $this->belongsToMany(ProductLabel::class, 'product_label_product')->orderBy('position')->orderBy('product_labels.id');
    }

    /**
     * @return BelongsTo<AvailabilityStatus, $this>
     */
    public function availabilityStatus(): BelongsTo
    {
        return $this->belongsTo(AvailabilityStatus::class);
    }

    /**
     * Štítky na zobrazenie: vlastné štítky, „Novinka“ (podľa nastavenia) a zľava v percentách.
     *
     * @return list<array{text: string, style: ?string, kind: string}>
     */
    public function displayLabels(?int $price = null, ?int $compareAt = null): array
    {
        $labels = [];

        if ($compareAt && $price !== null && $compareAt > $price) {
            $labels[] = ['text' => '−'.(int) round((1 - $price / $compareAt) * 100).' %', 'style' => null, 'kind' => 'sale'];
        }

        foreach ($this->relationLoaded('labels') ? $this->labels : $this->labels()->get() as $label) {
            $labels[] = ['text' => $label->name, 'style' => $label->style(), 'kind' => 'custom'];
        }

        $newDays = (int) rescue(fn () => app(CatalogSettings::class)->new_label_days, 30, false);

        if ($newDays > 0 && $this->created_at?->gt(now()->subDays($newDays))) {
            $labels[] = ['text' => __('catalog::shop.new_label'), 'style' => null, 'kind' => 'new'];
        }

        return $labels;
    }

    /**
     * Stav dostupnosti na zobrazenie: vlastný stav z administrácie, inak podľa skladu.
     *
     * @return array{text: string, color: string, available: bool}|null null = nezobrazovať
     */
    public function displayAvailability(): ?array
    {
        $settings = rescue(fn () => app(CatalogSettings::class), null, false);

        if ($settings !== null && ! $settings->show_stock_status) {
            return null;
        }

        if ($status = $this->availabilityStatus) {
            return ['text' => $status->name, 'color' => $status->safeColor(), 'available' => $status->is_purchasable && $this->isAvailable()];
        }

        $available = $this->isAvailable();

        if (! $available) {
            return ['text' => __('catalog::shop.sold_out'), 'color' => '#a1a1aa', 'available' => false];
        }

        if ($this->isPreorder()) {
            return ['text' => __('catalog::shop.preorder'), 'color' => '#f2a52a', 'available' => true];
        }

        $showQuantity = $settings === null || $settings->show_stock_quantity;
        $quantity = $this->track_stock && ! $this->hasVariants() ? $this->stock_quantity : null;

        if ($showQuantity && $quantity !== null && $quantity > 0 && $quantity <= 5) {
            return ['text' => trans_choice('catalog::shop.last_pieces', $quantity, ['count' => $quantity]), 'color' => '#f2a52a', 'available' => true];
        }

        return ['text' => __('catalog::shop.in_stock'), 'color' => '#43a047', 'available' => true];
    }

    /**
     * @return BelongsToMany<Category, $this>
     */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class)->withPivot('position');
    }

    /**
     * @param  Builder<Product>  $query
     */
    public function scopeVisible(Builder $query): void
    {
        $query->where('is_visible', true);

        // Na trhu sa nezobrazia produkty, ktoré sa na ňom nepredávajú.
        if (($market = app(MarketContext::class)->current()) !== null) {
            $query->whereDoesntHave('hiddenMarkets', fn (Builder $markets) => $markets->whereKey($market->id));
        }
    }

    /**
     * Vyhľadávanie bez ohľadu na veľké písmená a diakritiku. Všetky slová musia sedieť.
     *
     * @param  Builder<Product>  $query
     */
    public function scopeSearch(Builder $query, string $term): void
    {
        foreach (preg_split('/\s+/', static::normalizeForSearch($term)) ?: [] as $word) {
            if ($word !== '') {
                $query->where('search_text', 'like', '%'.addcslashes($word, '%_\\').'%');
            }
        }
    }

    /**
     * Cena pre zákazníka v danej mene (najmenšie jednotky, s DPH), alebo null, ak cena nie je zadaná.
     */
    public function priceIn(?string $currency = null): ?int
    {
        return self::withExpiryDiscount($this->regularPriceIn($currency), app(StockLots::class)->expiryDiscountPercent($this, null));
    }

    /**
     * Cena bez automatickej zľavy pri blížiacej sa expirácii, pre zákaznícku skupinu zákazníka
     * (vlastná cena skupiny, inak bežná cena so zľavou skupiny).
     */
    public function regularPriceIn(?string $currency = null): ?int
    {
        $currency ??= app(CurrencyContext::class)->current();
        $group = app(PriceContext::class)->group();

        if ($group !== null && ($groupPrice = $this->groupPriceIn($group, $currency)) !== null) {
            return $groupPrice;
        }

        $base = $this->basePriceIn($currency);

        return $group !== null && $base !== null ? $group->applyDiscount($base) : $base;
    }

    /** Zobrazujú sa ceny hlavne bez DPH (zákazník z B2B skupiny u platiteľa DPH)? */
    public static function showsNetPrices(): bool
    {
        return app(PriceContext::class)->showsNetPrices() && app(TaxCalculator::class)->isVatPayer();
    }

    /** Cena na zobrazenie: s DPH, alebo bez DPH pre B2B skupinu. */
    public function displayPrice(?int $gross): ?int
    {
        return $gross === null || ! self::showsNetPrices() ? $gross : TaxCalculator::netFromGross($gross, $this->vatRate());
    }

    /**
     * Bežná cena pre všetkých zákazníkov (bez skupín a bez zľavy pri expirácii).
     */
    public function basePriceIn(?string $currency = null): ?int
    {
        $currency ??= app(CurrencyContext::class)->current();

        // Na trhu: vlastná cena trhu, inak bežná cena upravená o percentá trhu.
        if (($market = app(MarketContext::class)->pricingFor($currency)) !== null) {
            $row = $this->marketPriceFor($market);

            if ($row !== null) {
                return app(TaxCalculator::class)->grossFromEntered($row->amount, $this->vatRate());
            }

            $standard = $this->standardBasePriceIn($currency);

            return $standard === null ? null : $market->adjust($standard);
        }

        return $this->standardBasePriceIn($currency);
    }

    /**
     * Bežná cena bez trhu: zadaná v mene, inak prepočítaná z predvolenej meny.
     */
    public function standardBasePriceIn(string $currency): ?int
    {
        $entered = $this->enteredPriceIn($currency);

        if ($entered !== null) {
            return app(TaxCalculator::class)->grossFromEntered($entered, $this->vatRate());
        }

        // Cena v mene chýba: prepočet z predvolenej meny kurzom (so zaokrúhlením meny).
        return $this->convertedFromDefault(fn (string $default) => $this->standardBasePriceIn($default), $currency);
    }

    /**
     * Vlastná cena produktu pre skupinu (s DPH); v mene bez ceny prepočet z predvolenej meny.
     */
    public function groupPriceIn(CustomerGroup $group, string $currency): ?int
    {
        $row = $this->groupPrices->first(fn (ProductGroupPrice $price) => $price->customer_group_id === $group->id && $price->currency === $currency);

        if ($row !== null) {
            return app(TaxCalculator::class)->grossFromEntered($row->amount, $this->vatRate());
        }

        return $this->convertedFromDefault(fn (string $default) => $this->groupPriceIn($group, $default), $currency);
    }

    /**
     * @return HasMany<ProductGroupPrice, $this>
     */
    public function groupPrices(): HasMany
    {
        return $this->hasMany(ProductGroupPrice::class)->whereNull('product_variant_id');
    }

    /**
     * Všetky ceny pre skupiny vrátane cien variantov (správa v administrácii).
     *
     * @return HasMany<ProductGroupPrice, $this>
     */
    public function allGroupPrices(): HasMany
    {
        return $this->hasMany(ProductGroupPrice::class);
    }

    /**
     * @return HasMany<QuantityDiscount, $this>
     */
    public function quantityDiscounts(): HasMany
    {
        return $this->hasMany(QuantityDiscount::class)->orderBy('min_quantity');
    }

    /**
     * Množstevné zľavy pre skupinu zákazníka (všeobecné aj pre jeho skupinu), od najmenšieho počtu.
     *
     * @return Collection<int, QuantityDiscount>
     */
    public function applicableQuantityDiscounts(): Collection
    {
        $groupId = app(PriceContext::class)->groupId();

        return $this->quantityDiscounts
            ->filter(fn (QuantityDiscount $discount) => $discount->customer_group_id === null || $discount->customer_group_id === $groupId)
            ->sortBy('min_quantity')->values();
    }

    /**
     * Cena za kus po množstevnej zľave (najvyššia zľava, na ktorú má zákazník pri danom počte nárok).
     */
    public function withQuantityDiscount(int $unitPrice, int $quantity): int
    {
        $percent = (float) $this->applicableQuantityDiscounts()
            ->filter(fn (QuantityDiscount $discount) => $discount->min_quantity <= $quantity)
            ->max('discount_percent');

        return $percent > 0 ? (int) round($unitPrice * (100 - $percent) / 100) : $unitPrice;
    }

    /**
     * Zníži cenu o zľavu pri blížiacej sa expirácii.
     */
    public static function withExpiryDiscount(?int $price, int $percent): ?int
    {
        return $price === null || $percent === 0 ? $price : (int) round($price * (100 - $percent) / 100);
    }

    /**
     * @param  Closure(string): ?int  $inDefault
     */
    private function convertedFromDefault(Closure $inDefault, string $currency): ?int
    {
        $currencies = app(Currencies::class);
        $default = $currencies->default();

        if ($currency === $default || ! $currencies->hasRate($currency)) {
            return null;
        }

        $amount = $inDefault($default);

        return $amount === null ? null : $currencies->convert($amount, $default, $currency);
    }

    /**
     * Pôvodná (prečiarknutá) cena s DPH, ak je produkt v zľave.
     */
    public function compareAtPriceIn(?string $currency = null): ?int
    {
        $currency ??= app(CurrencyContext::class)->current();
        $price = $this->priceIn($currency);
        $regular = $this->regularPriceIn($currency);
        $compareAt = $this->compareAtGrossIn($currency);

        // Pri zľave pre blížiacu sa expiráciu sa prečiarkne bežná cena (ak nie je zadaná vyššia).
        if ($price !== null && $regular !== null && $regular > $price) {
            return max($regular, $compareAt ?? 0);
        }

        return $compareAt !== null && $price !== null && $compareAt > $price ? $compareAt : null;
    }

    /**
     * Zadaná pôvodná cena s DPH (na trhu jeho pôvodná cena, inak bežná upravená o percentá trhu).
     */
    private function compareAtGrossIn(string $currency): ?int
    {
        if (($market = app(MarketContext::class)->pricingFor($currency)) !== null) {
            $row = $this->marketPriceFor($market);

            if ($row !== null) {
                return $row->compare_at_amount === null ? null : app(TaxCalculator::class)->grossFromEntered($row->compare_at_amount, $this->vatRate());
            }

            $standard = $this->standardCompareAtGrossIn($currency);

            return $standard === null ? null : $market->adjust($standard);
        }

        return $this->standardCompareAtGrossIn($currency);
    }

    private function standardCompareAtGrossIn(string $currency): ?int
    {
        $row = $this->prices->firstWhere('currency', $currency);

        if ($row !== null) {
            return $row->compare_at_amount === null ? null : app(TaxCalculator::class)->grossFromEntered($row->compare_at_amount, $this->vatRate());
        }

        // Bez ceny v mene: prepočítaná pôvodná cena z predvolenej meny.
        return $this->convertedFromDefault(fn (string $default) => $this->standardCompareAtGrossIn($default), $currency);
    }

    /**
     * Cena tak, ako ju obchodník zadal (s DPH alebo bez DPH podľa nastavení).
     */
    public function enteredPriceIn(?string $currency = null): ?int
    {
        $currency ??= app(CurrencyContext::class)->current();

        return $this->prices->firstWhere('currency', $currency)?->amount;
    }

    public function enteredCompareAtPriceIn(?string $currency = null): ?int
    {
        $currency ??= app(CurrencyContext::class)->current();

        return $this->prices->firstWhere('currency', $currency)?->compare_at_amount;
    }

    /**
     * Uloží cenu (a voliteľne pôvodnú cenu pri zľave). Zmena ceny sa zapíše do histórie cien.
     */
    public function setPrice(string $currency, int $amount, ?int $compareAt = null): void
    {
        $previous = $this->prices()->where('currency', $currency)->value('amount');

        ProductPrice::query()->updateOrCreate(
            ['product_id' => $this->id, 'product_variant_id' => null, 'currency' => $currency],
            ['amount' => $amount, 'compare_at_amount' => $compareAt],
        );
        $this->unsetRelation('prices');

        if ($previous === null || (int) $previous !== $amount) {
            DB::table('product_price_history')->insert([
                'product_id' => $this->id,
                'currency' => $currency,
                'amount' => $amount,
                'recorded_at' => now(),
            ]);
        }
    }

    /**
     * Najnižšia cena za posledných 30 dní (s DPH) – zobrazuje sa pri zľave podľa smernice Omnibus.
     */
    public function lowestPriceIn30Days(?string $currency = null): ?int
    {
        $currency ??= app(CurrencyContext::class)->current();

        // Na trhu: história vlastnej ceny trhu, inak história bežnej ceny upravená o percentá trhu.
        if (($market = app(MarketContext::class)->pricingFor($currency)) !== null) {
            if ($this->marketPriceFor($market) !== null) {
                return $this->lowestFromHistory($currency, $market->id);
            }

            $standard = $this->standardLowestPriceIn30Days($currency);

            return $standard === null ? null : $market->adjust($standard);
        }

        return $this->standardLowestPriceIn30Days($currency);
    }

    private function standardLowestPriceIn30Days(string $currency): ?int
    {
        // Bez vlastnej ceny v mene sa história prepočíta z predvolenej meny.
        if ($this->prices->firstWhere('currency', $currency) === null) {
            $converted = $this->convertedFromDefault(fn (string $default) => $this->standardLowestPriceIn30Days($default), $currency);

            if ($converted !== null) {
                return $converted;
            }
        }

        return $this->lowestFromHistory($currency, null);
    }

    private function lowestFromHistory(string $currency, ?int $marketId): ?int
    {
        $since = now()->subDays(30);
        $history = DB::table('product_price_history')
            ->where('product_id', $this->id)->where('currency', $currency)
            ->where(fn ($query) => $marketId === null ? $query->whereNull('market_id') : $query->where('market_id', $marketId));

        $amounts = (clone $history)->where('recorded_at', '>=', $since)->pluck('amount')->all();

        // Cena platná na začiatku obdobia (posledná zmena pred ním).
        $atStart = (clone $history)->where('recorded_at', '<', $since)->orderByDesc('recorded_at')->value('amount');

        if ($atStart !== null) {
            $amounts[] = $atStart;
        }

        if ($amounts === []) {
            return null;
        }

        return app(TaxCalculator::class)->grossFromEntered((int) min($amounts), $this->vatRate());
    }

    /**
     * Dá sa kúpiť dané množstvo?
     */
    /** @var array<string, Closure(Product): bool> Ďalšie podmienky dostupnosti z modulov (napr. rezervovaný kus). */
    private static array $availabilityChecks = [];

    /**
     * @param  Closure(Product): bool  $check  false = produkt sa teraz nedá kúpiť
     */
    public static function addAvailabilityCheck(string $key, Closure $check): void
    {
        self::$availabilityChecks[$key] = $check;
    }

    /**
     * Podmienky dostupnosti okrem skladu: kontroly modulov (napr. rezervovaný kus) a vlastný stav,
     * ktorý nedovoľuje nákup (napr. „Nedostupné“).
     */
    public function passesAvailabilityChecks(): bool
    {
        foreach (self::$availabilityChecks as $check) {
            if (! $check($this)) {
                return false;
            }
        }

        return ! ($this->availability_status_id !== null && $this->availabilityStatus?->is_purchasable === false);
    }

    public function isAvailable(int $quantity = 1): bool
    {
        if (! $this->is_visible) {
            return false;
        }

        if (! $this->passesAvailabilityChecks()) {
            return false;
        }

        // Balíček je dostupný, ak sú dostupné všetky zložky v potrebnom počte.
        if ($this->isBundle()) {
            return $this->bundleItems->isNotEmpty() && $this->bundleItems->every(fn (BundleItem $item) => $item->variant
                ? $item->variant->setRelation('product', $item->product)->isAvailable($quantity * $item->quantity)
                : (bool) $item->product?->isAvailable($quantity * $item->quantity));
        }

        // Produkt s variantmi je dostupný, ak je dostupný aspoň jeden variant.
        if ($this->hasVariants()) {
            return $this->variants->contains(fn (ProductVariant $variant) => $variant->setRelation('product', $this)->isAvailable($quantity));
        }

        return ! $this->track_stock || $this->sellableStock() >= $quantity || $this->canPreorder($quantity, $this->sellableStock(), $this->stock_quantity);
    }

    /** Prijíma produkt predobjednávky? (iba so zapnutou funkciou a sledovaným skladom) */
    public function acceptsPreorders(): bool
    {
        return $this->preorder_enabled && $this->track_stock && ! $this->is_bundle && CatalogFeatures::enabled('preorders');
    }

    /**
     * Dá sa predobjednať chýbajúce množstvo? (v rámci limitu predobjednávok)
     *
     * @param  int  $stock  celkový stav (pri predobjednávkach môže byť záporný)
     */
    public function canPreorder(int $quantity, int $sellable, int $stock): bool
    {
        if (! $this->acceptsPreorders()) {
            return false;
        }

        if ($this->preorder_limit === null) {
            return true;
        }

        return max(0, $quantity - $sellable) + max(0, -$stock) <= $this->preorder_limit;
    }

    /** Bude daný počet kusov (aspoň sčasti) predobjednávkou? */
    public function isPreorder(int $quantity = 1): bool
    {
        return $this->acceptsPreorders() && ! $this->hasVariants() && $this->sellableStock() < $quantity;
    }

    /**
     * Najväčší počet kusov vrátane predobjednávok (null = bez obmedzenia).
     */
    public function preorderMax(int $sellable, int $stock): ?int
    {
        return $this->preorder_limit === null ? null : $sellable + max(0, $this->preorder_limit - max(0, -$stock));
    }

    /**
     * Počet kusov, ktoré sa dajú predať (bez tovaru v neaktívnych skladoch a expirovaného).
     */
    public function sellableStock(): int
    {
        return max(0, $this->stock_quantity - app(StockLots::class)->blockedQuantity($this, null));
    }

    /**
     * Najväčšie množstvo, ktoré sa dá kúpiť (null = bez obmedzenia skladom).
     */
    /**
     * Doplnkové voľby k produktu (zobrazia sa iba so zapnutou funkciou).
     *
     * @return BelongsToMany<Addon, $this>
     */
    public function addons(): BelongsToMany
    {
        return $this->belongsToMany(Addon::class);
    }

    /**
     * @return Collection<int, Addon>
     */
    public function availableAddons(): Collection
    {
        return CatalogFeatures::enabled('addons') ? $this->addons()->active()->get() : collect();
    }

    /**
     * Zložky balíčka.
     *
     * @return HasMany<BundleItem, $this>
     */
    public function bundleItems(): HasMany
    {
        return $this->hasMany(BundleItem::class, 'bundle_id')->orderBy('position')->orderBy('id');
    }

    /**
     * Súvisiace články blogu (ak je zapnutý modul Blog).
     *
     * @return BelongsToMany<Model, $this>
     */
    public function blogPosts(): BelongsToMany
    {
        return $this->belongsToMany(Post::class, 'blog_post_product', 'product_id', 'blog_post_id');
    }

    /**
     * Zásoby po skladoch a šaržiach.
     *
     * @return HasMany<StockLot, $this>
     */
    public function stockLots(): HasMany
    {
        return $this->hasMany(StockLot::class);
    }

    /** Je produkt balíček? (iba so zapnutou funkciou balíčkov) */
    public function isBundle(): bool
    {
        return $this->is_bundle && CatalogFeatures::enabled('bundles');
    }

    /**
     * Súčet cien zložiek (na zobrazenie úspory pri balíčku).
     */
    public function bundleComponentsPrice(?string $currency = null): ?int
    {
        if (! $this->isBundle()) {
            return null;
        }

        $sum = 0;

        foreach ($this->bundleItems as $item) {
            $price = $item->variant ? $item->variant->setRelation('product', $item->product)->priceIn($currency) : $item->product?->priceIn($currency);

            if ($price === null) {
                return null;
            }

            $sum += $price * $item->quantity;
        }

        return $sum;
    }

    public function maxPurchasableQuantity(): ?int
    {
        $max = $this->track_stock ? $this->sellableStock() : null;

        if ($max !== null && $this->acceptsPreorders()) {
            $max = $this->preorderMax($max, $this->stock_quantity);
        }

        // Balíček: koľko kompletných balíčkov sa dá zložiť zo skladu zložiek.
        if ($this->isBundle()) {
            $max = null;

            foreach ($this->bundleItems as $item) {
                $componentMax = $item->variant ? $item->variant->setRelation('product', $item->product)->maxPurchasableQuantity() : $item->product?->maxPurchasableQuantity();

                if ($componentMax !== null) {
                    $max = min($max ?? PHP_INT_MAX, intdiv($componentMax, max(1, $item->quantity)));
                }
            }
        }

        // Jedinečný kus (napr. zviera) sa dá kúpiť iba raz.
        return $this->isUnique() ? min(1, $max ?? 1) : $max;
    }

    /**
     * Typ produktu (iba ak je funkcia typov zapnutá).
     *
     * @return BelongsTo<ProductType, $this>
     */
    public function productType(): BelongsTo
    {
        return $this->belongsTo(ProductType::class);
    }

    private function activeType(): ?ProductType
    {
        return $this->product_type_id !== null && CatalogFeatures::enabled('product_types') ? $this->productType : null;
    }

    /** Potrebuje tovar dopravu? (služby a digitálne produkty nie) */
    public function requiresShipping(): bool
    {
        // Digitálny produkt sa neposiela.
        if ($this->isDigital()) {
            return false;
        }

        return $this->activeType()?->requires_shipping ?? true;
    }

    /** Je produkt digitálny (súbory na stiahnutie)? Iba so zapnutou funkciou. */
    public function isDigital(): bool
    {
        return $this->is_digital && CatalogFeatures::enabled('digital');
    }

    /**
     * Súbory na stiahnutie.
     *
     * @return HasMany<ProductFile, $this>
     */
    public function files(): HasMany
    {
        return $this->hasMany(ProductFile::class)->orderBy('position')->orderBy('id');
    }

    public function isUnique(): bool
    {
        return (bool) $this->activeType()?->is_unique;
    }

    /** Merná jednotka ceny za jednotku (kg, l, m), alebo null. */
    public function unit(): ?string
    {
        $type = $this->activeType();

        return $type !== null && $type->hasUnitPrice() && (float) $this->unit_amount > 0 ? $type->unit : null;
    }

    /**
     * Cena za mernú jednotku (napr. za 1 kg) s DPH.
     */
    public function unitPriceIn(?string $currency = null): ?int
    {
        $price = $this->priceIn($currency);

        return $price === null || $this->unit() === null ? null : (int) round($price / (float) $this->unit_amount);
    }

    public function url(): string
    {
        return route('catalog.product', $this->slugIn(app(LocalizedUrls::class)->current()) ?? $this->slug);
    }

    /**
     * @return list<string>
     */
    public function imageUrls(): array
    {
        return array_values(array_map(
            fn (string $path) => Storage::disk('public')->url($path),
            array_filter($this->images ?? [], 'is_string'),
        ));
    }

    public function mainImageUrl(): ?string
    {
        return $this->imageUrls()[0] ?? null;
    }

    public static function normalizeForSearch(string $text): string
    {
        return Str::of(strip_tags($text))->ascii()->lower()->squish()->toString();
    }
}

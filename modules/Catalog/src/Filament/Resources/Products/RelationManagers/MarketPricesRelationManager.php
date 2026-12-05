<?php

namespace Modules\Catalog\Filament\Resources\Products\RelationManagers;

use App\Core\Markets\Markets;
use App\Core\Support\Price;
use App\Filament\Forms\MoneyInput;
use App\Models\Market;
use App\Settings\TaxSettings;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rules\Unique;
use Modules\Catalog\Models\MarketPrice;
use Modules\Catalog\Models\Product;
use Modules\Catalog\Models\ProductVariant;

/**
 * Vlastné ceny produktu a variantov na trhoch (napr. vyššia cena pre Nemecko).
 */
class MarketPricesRelationManager extends RelationManager
{
    protected static string $relationship = 'allMarketPrices';

    protected static function getModelLabel(): ?string
    {
        return __('admin.markets.price_label');
    }

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.markets.prices_title');
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return app(Markets::class)->enabled();
    }

    public function form(Schema $schema): Schema
    {
        $t = fn (string $key) => __('admin.markets.'.$key);
        /** @var Product $product */
        $product = $this->getOwnerRecord();
        $currency = fn (Get $get) => Market::query()->find($get('market_id'))?->currency ?? '';

        return $schema->columns(2)->components([
            Select::make('market_id')->label($t('market'))->required()->live()->native(false)
                ->options(fn () => app(Markets::class)->active()->mapWithKeys(fn (Market $market) => [$market->id => $market->name.' · '.$market->currency])->all())
                ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, Get $get) => $rule
                    ->where('product_id', $product->id)
                    ->where(fn ($query) => filled($get('product_variant_id')) ? $query->where('product_variant_id', $get('product_variant_id')) : $query->whereNull('product_variant_id')))
                ->validationMessages(['unique' => $t('duplicate')]),
            Select::make('product_variant_id')->label(__('catalog::admin.variants.variant'))->placeholder($t('whole_product'))
                ->options(fn () => $product->variants()->with('values')->get()->mapWithKeys(fn (ProductVariant $variant) => [$variant->id => $variant->name()])->all())
                ->visible(fn () => $product->hasVariants()),
            TextInput::make('amount')->label($t('price'))->required()
                ->helperText(fn () => app(TaxSettings::class)->vat_payer && ! app(TaxSettings::class)->prices_include_vat ? __('catalog::admin.product.price_help_net') : __('catalog::admin.product.price_help'))
                ->rule(MoneyInput::RULE)->inputMode('decimal')->suffix($currency)
                ->formatStateUsing(fn ($state, ?MarketPrice $record) => is_numeric($state) && $record ? Price::toDecimal((int) $state, $record->currency) : $state)
                ->dehydrateStateUsing(fn ($state, Get $get) => Price::toMinor((string) $state, $currency($get))),
            TextInput::make('compare_at_amount')->label($t('compare_at'))
                ->rule(MoneyInput::RULE)->inputMode('decimal')->suffix($currency)
                ->formatStateUsing(fn ($state, ?MarketPrice $record) => is_numeric($state) && $record ? Price::toDecimal((int) $state, $record->currency) : $state)
                ->dehydrateStateUsing(fn ($state, Get $get) => $state === null || $state === '' ? null : Price::toMinor((string) $state, $currency($get))),
        ]);
    }

    public function table(Table $table): Table
    {
        $t = fn (string $key) => __('admin.markets.'.$key);
        // Mena ceny je vždy mena trhu (pri uložení sa doplní).
        $withCurrency = function (array $data): array {
            $data['currency'] = Market::query()->find($data['market_id'] ?? null)?->currency ?? '';

            return $data;
        };

        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['market', 'variant.values']))
            ->columns([
                TextColumn::make('market.name')->label($t('market'))->weight('medium'),
                TextColumn::make('variant')->label(__('catalog::admin.variants.variant'))->placeholder($t('whole_product'))
                    ->state(fn (MarketPrice $record) => $record->variant?->name()),
                TextColumn::make('amount')->label($t('price'))
                    ->formatStateUsing(fn (int $state, MarketPrice $record) => Price::format($state, $record->currency)),
                TextColumn::make('compare_at_amount')->label($t('compare_at'))->placeholder('—')
                    ->formatStateUsing(fn (?int $state, MarketPrice $record) => $state === null ? null : Price::format($state, $record->currency)),
            ])
            ->description($t('prices_help'))
            ->headerActions([CreateAction::make()->label(__('admin.markets.price_add'))->modalHeading(__('admin.markets.price_add'))->mutateDataUsing($withCurrency)])
            ->recordActions([EditAction::make()->modalHeading(__('admin.markets.price_edit'))->mutateDataUsing($withCurrency), DeleteAction::make()])
            ->paginated(false);
    }
}

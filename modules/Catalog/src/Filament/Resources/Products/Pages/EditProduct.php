<?php

namespace Modules\Catalog\Filament\Resources\Products\Pages;

use App\Core\Support\CurrencyContext;
use App\Core\Support\Price;
use App\Filament\Concerns\FillsContentTranslations;
use App\Filament\Concerns\HasHeaderSave;
use App\Filament\Pages\RecordHeading;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Modules\Catalog\CustomFields\CustomField;
use Modules\Catalog\CustomFields\CustomFieldValues;
use Modules\Catalog\Filament\Resources\Products\ProductResource;
use Modules\Catalog\Models\Product;
use Modules\Catalog\Models\StockMovement;
use Modules\Catalog\ProductWarnings;
use Modules\Catalog\StockService;

class EditProduct extends EditRecord
{
    use FillsContentTranslations, HandlesProductPrice, HasHeaderSave;

    protected static string $resource = ProductResource::class;

    /**
     * Zoznamy produktu (varianty, zľavy, sklad) sú priamo v záložkách formulára. Vnorené formuláre
     * HTML nedovoľuje, preto formulár produktu nie je obalený značkou <form> a ukladá sa cez Livewire.
     */
    public function hasFormWrapper(): bool
    {
        return false;
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([$this->getFormContentComponent()]);
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var Product $product */
        $product = $this->getRecord();
        $currency = app(CurrencyContext::class)->current();
        $price = $product->enteredPriceIn($currency);
        $compareAt = $product->enteredCompareAtPriceIn($currency);

        $data = $this->fillContentTranslations($data);
        $data['price'] = $price === null ? null : Price::toDecimal($price, $currency);
        $data['compare_at_price'] = $compareAt === null ? null : Price::toDecimal($compareAt, $currency);
        // Preložiteľné polia v jazyku, ktorý sa práve upravuje (bez náhrady za iný jazyk).
        $data['custom_fields'] = app(CustomFieldValues::class)->get(CustomField::PRODUCT, $product->id, $this->currentEditingLocale(), fallback: false);

        foreach ($product->prices->whereNull('product_variant_id')->where('currency', '!=', $currency) as $row) {
            $data['other_prices'][$row->currency] = [
                'price' => Price::toDecimal($row->amount, $row->currency),
                'compare_at' => $row->compare_at_amount === null ? null : Price::toDecimal($row->compare_at_amount, $row->currency),
            ];
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return $this->extractPrice($data);
    }

    protected function afterSave(): void
    {
        /** @var Product $product */
        $product = $this->getRecord();
        $this->savePrice($product);
    }

    /** Hlavička: fotka, názov a pod ním viditeľnosť, varianty, cena, sklad a upozornenia. */
    public function getHeading(): string|Htmlable
    {
        /** @var Product $product */
        $product = ProductWarnings::withCounts(Product::query()->whereKey($this->getRecord()->getKey()))->firstOrFail();
        $t = fn (string $key, array $replace = []) => __('catalog::admin.product.'.$key, $replace);
        $currency = app(CurrencyContext::class)->current();
        $price = $product->priceIn($currency);
        $warnings = count(app(ProductWarnings::class)->for($product));
        $stock = $product->variants_count > 0 ? (int) $product->variants_sum_stock_quantity : (int) $product->stock_quantity;
        $image = collect($product->images ?? [])->first(fn ($path) => is_string($path));

        return RecordHeading::make($product->name, [
            ['text' => $product->is_visible ? $t('visible') : $t('hidden'), 'tone' => $product->is_visible ? 'success' : 'muted'],
            $product->variants_count > 0 ? trans_choice('catalog::admin.product.variants_count', $product->variants_count, ['count' => $product->variants_count]) : null,
            $price === null ? null : ($product->variants_count > 0 ? $t('from_price', ['price' => Price::format($price, $currency)]) : Price::format($price, $currency)),
            $product->track_stock ? $t('in_stock', ['count' => $stock]) : null,
            $warnings > 0 ? ['text' => trans_choice('admin.list.warnings_count', $warnings, ['count' => $warnings]), 'tone' => 'warning', 'icon' => 'heroicon-o-exclamation-triangle'] : null,
        ], $image ? Storage::disk('public')->url($image) : null);
    }

    protected function getHeaderActions(): array
    {
        /** @var Product $product */
        $product = $this->getRecord();

        return [
            ...$this->localeSwitcherActions(),
            Action::make('view')->label(__('catalog::admin.product.view_in_shop'))->link()
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)->color('gray')
                ->url(fn () => $product->url(), shouldOpenInNewTab: true)
                ->visible(fn () => $product->is_visible),
            // Zriedkavé a nebezpečné akcie v menu „…“, aby sa hlavička zmestila aj na mobil.
            ActionGroup::make([
                Action::make('adjustStock')->label(__('catalog::admin.stock.adjust'))
                    ->icon(Heroicon::OutlinedArrowsUpDown)->color('gray')
                    ->visible(fn () => $product->track_stock)
                    ->schema([
                        TextInput::make('quantity')->label(__('catalog::admin.stock.adjust_quantity'))
                            ->helperText(__('catalog::admin.stock.adjust_quantity_help'))->integer()->required()->notIn([0]),
                        TextInput::make('note')->label(__('catalog::admin.stock.note'))->maxLength(255),
                    ])
                    ->action(function (array $data, StockService $stock) use ($product): void {
                        DB::transaction(function () use ($data, $stock, $product): void {
                            $locked = Product::query()->whereKey($product->id)->lockForUpdate()->firstOrFail();
                            $stock->adjust($locked, (int) $data['quantity'], StockMovement::MANUAL, null, $data['note'] ?? null);
                        });

                        Notification::make()->success()->title(__('catalog::admin.stock.adjusted'))->send();
                        $this->redirect(static::getUrl(['record' => $product]));
                    }),
                DeleteAction::make(),
            ])->color('gray')->button()->hiddenLabel()->icon(Heroicon::OutlinedEllipsisHorizontal),
            $this->headerSaveAction(),
        ];
    }
}

<?php

namespace Modules\Catalog\Filament\Resources\Products\Pages;

use App\Filament\Concerns\HasNewRecordTitle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\DB;
use Modules\Catalog\Filament\Resources\Products\ProductResource;
use Modules\Catalog\Models\Product;
use Modules\Catalog\VariantGenerator;
use RuntimeException;

class CreateProduct extends CreateRecord
{
    use HandlesProductPrice, HasNewRecordTitle;

    protected static string $resource = ProductResource::class;

    /** @var list<array{name: string, values: list<string>}> Možnosti variantov zadané pri vytváraní. */
    private array $pendingVariantOptions = [];

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->pendingVariantOptions = collect($data['variant_options'] ?? [])
            ->map(fn (array $option) => [
                'name' => trim((string) ($option['name'] ?? '')),
                'values' => array_values(array_unique(array_filter(array_map(fn ($value) => trim((string) $value), (array) ($option['values'] ?? []))))),
            ])
            ->filter(fn (array $option) => $option['name'] !== '' && $option['values'] !== [])
            ->values()->all();
        unset($data['variant_options']);

        return $this->extractPrice($data);
    }

    protected function afterCreate(): void
    {
        /** @var Product $product */
        $product = $this->getRecord();
        $this->savePrice($product);
        $this->createVariants($product);
    }

    /**
     * Z možností (napr. Veľkosť: S, M, L) vytvorí možnosti produktu a všetky kombinácie variantov.
     */
    private function createVariants(Product $product): void
    {
        if ($this->pendingVariantOptions === []) {
            return;
        }

        try {
            $created = DB::transaction(function () use ($product): int {
                foreach ($this->pendingVariantOptions as $position => $data) {
                    $option = $product->options()->create(['name' => $data['name'], 'position' => $position + 1]);

                    foreach ($data['values'] as $valuePosition => $value) {
                        $option->values()->create(['value' => $value, 'position' => $valuePosition + 1]);
                    }
                }

                return app(VariantGenerator::class)->generate($product);
            });
        } catch (RuntimeException $e) {
            Notification::make()->danger()->title($e->getMessage())->persistent()->send();

            return;
        }

        Notification::make()->success()->title(trans_choice('catalog::admin.variants.generated', $created, ['count' => $created]))->send();
    }

    protected function getRedirectUrl(): string
    {
        // Po vytvorení variantov rovno do ich záložky, kde sa dajú doplniť ceny a sklad.
        return static::getResource()::getUrl('edit', ['record' => $this->getRecord(), ...($this->pendingVariantOptions !== [] ? ['tab' => 'variants'] : [])]);
    }
}

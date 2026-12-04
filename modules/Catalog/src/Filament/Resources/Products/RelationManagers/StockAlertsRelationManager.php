<?php

namespace Modules\Catalog\Filament\Resources\Products\RelationManagers;

use Filament\Actions\DeleteAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Modules\Catalog\Models\StockAlert;

/**
 * Strážny pes pri produkte: kto čaká na naskladnenie.
 */
class StockAlertsRelationManager extends RelationManager
{
    protected static string $relationship = 'stockAlerts';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('catalog::admin.stock_alerts.title');
    }

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        $count = $ownerRecord->stockAlerts()->pending()->count();

        return $count > 0 ? (string) $count : null;
    }

    public function table(Table $table): Table
    {
        $t = fn (string $key) => __('catalog::admin.stock_alerts.'.$key);

        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('variant.values')->latest())
            ->description($t('help'))
            ->columns([
                TextColumn::make('email')->label($t('email'))->searchable(),
                TextColumn::make('variant')->label($t('variant'))->placeholder('—')
                    ->state(fn (StockAlert $record) => $record->variant?->name()),
                TextColumn::make('created_at')->label($t('created'))->dateTime('j. n. Y H:i'),
                TextColumn::make('notified_at')->label($t('notified'))->dateTime('j. n. Y H:i')->placeholder($t('pending')),
            ])
            ->recordActions([DeleteAction::make()]);
    }
}

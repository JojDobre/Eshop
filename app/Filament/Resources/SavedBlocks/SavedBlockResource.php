<?php

namespace App\Filament\Resources\SavedBlocks;

use App\Core\Blocks\BlockTypes;
use App\Filament\AdminGroup;
use App\Filament\Forms\BlockBuilder;
use App\Filament\Pages\ManageBlocks;
use App\Filament\Resources\SavedBlocks\Pages\CreateSavedBlock;
use App\Filament\Resources\SavedBlocks\Pages\EditSavedBlock;
use App\Filament\Resources\SavedBlocks\Pages\ListSavedBlocks;
use App\Filament\Tables\AdminColumns;
use App\Models\SavedBlock;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use UnitEnum;

/**
 * Knižnica uložených sekcií – bloky, ktoré sa vkladajú na viac miest naraz.
 */
class SavedBlockResource extends Resource
{
    protected static ?string $model = SavedBlock::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static bool $hasTitleCaseModelLabel = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookmark;

    protected static ?int $navigationSort = 6;

    protected static ?string $slug = 'saved-blocks';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminGroup::Content;
    }

    /** V menu pod položkou „Bloky“. */
    public static function getNavigationParentItem(): ?string
    {
        return ManageBlocks::getNavigationLabel();
    }

    public static function getModelLabel(): string
    {
        return __('admin.saved_blocks.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.saved_blocks.plural');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('settings.manage') ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        $t = fn (string $key) => __('admin.saved_blocks.'.$key);

        // Jedna karta „Sekcia“ s upozornením, názvom a blokmi v riadkoch (podľa návrhu).
        return $schema->columns(1)->components([
            Section::make($t('section'))->description($t('section_help'))->inlineLabel()
                ->extraAttributes(['class' => 'admin-rows admin-card-narrow'])
                ->schema([
                    // Fialové upozornenie s okrajom: koľko a ktorých miest úprava ovplyvní.
                    View::make('filament.notice')->columnSpanFull()
                        ->viewData(fn (?SavedBlock $record) => ['text' => $record ? self::usageNotice($record) : ''])
                        ->visible(fn (?SavedBlock $record) => $record !== null),
                    TextInput::make('name')->label($t('name'))->belowLabel($t('name_help'))->required()->maxLength(120),
                    // Uložená sekcia nemôže obsahovať ďalšiu uloženú sekciu (zabráni cyklom).
                    BlockBuilder::make('blocks', ['saved'])->hiddenLabel(false)->label($t('blocks_title'))->belowLabel($t('blocks_help')),
                ]),
        ]);
    }

    /** Text upozornenia: počet miest a ich zoznam („… – Stránka Kontakt, Kategória Potraviny“). */
    public static function usageNotice(SavedBlock $record): string
    {
        $usages = self::usages($record);
        $text = trans_choice('admin.saved_blocks.used_in', count($usages), ['count' => count($usages)]);

        return $usages === [] ? $text : $text.' '.collect($usages)->pluck('label')->implode(', ').'.';
    }

    public static function table(Table $table): Table
    {
        $t = fn (string $key) => __('admin.saved_blocks.'.$key);

        return $table
            ->columns([
                AdminColumns::iconTile(Heroicon::OutlinedSquare3Stack3d),
                TextColumn::make('name')->label($t('section'))->weight('semibold')->searchable()->sortable()
                    ->description(fn (SavedBlock $record) => self::blockSummary($record)),
                TextColumn::make('blocks_count')->label($t('blocks'))->state(fn (SavedBlock $record) => count($record->blockList()))->alignEnd()
                    ->extraCellAttributes(['data-mobile' => 'hidden']),
                TextColumn::make('usages')->label($t('used'))
                    ->state(fn (SavedBlock $record) => self::usageCount($record))
                    ->formatStateUsing(fn (int $state) => trans_choice('admin.saved_blocks.used_short', $state, ['count' => $state]))
                    ->color(fn (int $state) => $state === 0 ? 'gray' : null)
                    ->extraCellAttributes(['data-mobile' => 'hidden']),
                AdminColumns::warnings(fn (SavedBlock $record) => self::usageCount($record) === 0 ? [['text' => $t('unused_warning')]] : [])
                    ->extraCellAttributes(['data-mobile' => 'hidden']),
                // Telefón: dlaždica, názov, počet blokov a kde je vložená (F-M-Sekcie).
                AdminColumns::mobileRow(
                    tile: fn () => ['bg' => '#eef2ff', 'fg' => '#4f46e5',
                        'icon' => \Filament\Support\generate_icon_html(Heroicon::OutlinedSquare3Stack3d)?->toHtml()],
                    title: fn (SavedBlock $record) => $record->name,
                    meta: fn (SavedBlock $record) => trans_choice('admin.saved_blocks.blocks_count', count($record->blockList()), ['count' => count($record->blockList())])
                        .' · '.trans_choice('admin.saved_blocks.used_heading', self::usageCount($record), ['count' => self::usageCount($record)]),
                    warnings: fn (SavedBlock $record) => self::usageCount($record) === 0 ? [['text' => $t('unused_warning')]] : [],
                ),
            ])
            ->searchPlaceholder($t('search'))
            ->defaultSort('name')
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    Action::make('duplicate')->label($t('duplicate'))->icon(Heroicon::OutlinedDocumentDuplicate)
                        ->action(fn (SavedBlock $record) => self::duplicate($record)),
                    DeleteAction::make(),
                ])->icon(Heroicon::EllipsisHorizontal)->color('gray'),
            ])
            ->emptyStateHeading($t('empty'))
            ->emptyStateDescription($t('intro'));
    }

    /** Kópia sekcie s rovnakými blokmi vo všetkých jazykoch. */
    public static function duplicate(SavedBlock $record): SavedBlock
    {
        $copy = $record->replicate(['blocks']);
        $copy->setTranslations('blocks', $record->getTranslations('blocks'));
        $copy->name = $record->name.' (2)';
        $copy->save();

        return $copy;
    }

    /**
     * Druhy blokov v sekcii (názov a ikona) v poradí.
     *
     * @return list<array{label: string, icon: mixed, summary: string}>
     */
    public static function blockTypes(SavedBlock $record): array
    {
        $types = app(BlockTypes::class)->all();

        return array_map(function (array $block) use ($types): array {
            $type = $types[$block['type'] ?? ''] ?? null;
            $label = $type ? ($type->label)() : (string) ($block['type'] ?? '');

            return [
                'label' => $label,
                'icon' => $type?->icon ?? Heroicon::OutlinedSquare3Stack3d,
                'summary' => BlockBuilder::itemLabel('', $block) !== '' ? ltrim(BlockBuilder::itemLabel('', $block), ' ·') : '',
            ];
        }, $record->blockList());
    }

    /** Popis pod názvom: druhy blokov („Úvodný banner · Produkty“). */
    public static function blockSummary(SavedBlock $record): ?string
    {
        return collect(self::blockTypes($record))->pluck('label')->unique()->take(3)->implode(' · ') ?: null;
    }

    /**
     * Kde je sekcia vložená (úvodná stránka, oblasti, stránky, kategórie, články).
     *
     * @return list<array{label: string, icon: string}>
     */
    public static function usages(SavedBlock $record): array
    {
        $needles = ['"saved_block_id":'.$record->id.',', '"saved_block_id":'.$record->id.'}', '"saved_block_id":"'.$record->id.'"'];
        $sources = [
            'block_layouts' => ['key', 'heroicon-o-home'],
            'pages' => ['name', 'heroicon-o-document-text'],
            'categories' => ['name', 'heroicon-o-tag'],
            'blog_posts' => ['name', 'heroicon-o-newspaper'],
        ];
        $usages = [];

        foreach ($sources as $table => [$column, $icon]) {
            if (! DB::getSchemaBuilder()->hasTable($table) || ! DB::getSchemaBuilder()->hasColumn($table, 'blocks')) {
                continue;
            }

            $rows = DB::table($table)->where(function ($query) use ($needles): void {
                foreach ($needles as $needle) {
                    $query->orWhere('blocks', 'like', '%'.$needle.'%');
                }
            })->pluck($column);

            foreach ($rows as $value) {
                $usages[] = ['label' => self::usageLabel($table, (string) $value), 'icon' => $icon];
            }
        }

        return $usages;
    }

    /** Názov miesta: „Úvodná stránka“, „Stránka Kontakt“, „Kategória Potraviny“, „Článok …“. */
    private static function usageLabel(string $table, string $value): string
    {
        $decoded = json_decode($value, true);
        $name = is_array($decoded) ? (string) ($decoded[app()->getLocale()] ?? $decoded[config('app.locale')] ?? reset($decoded) ?: '') : $value;

        return match ($table) {
            'block_layouts' => $value === 'home' ? __('admin.blocks.home') : __('admin.saved_blocks.usage_area', ['name' => str_replace('area:', '', $value)]),
            'pages' => __('admin.saved_blocks.usage_page', ['name' => $name]),
            'categories' => __('admin.saved_blocks.usage_category', ['name' => $name]),
            default => __('admin.saved_blocks.usage_post', ['name' => $name]),
        };
    }

    /**
     * Na koľkých miestach je sekcia vložená.
     */
    public static function usageCount(SavedBlock $record): int
    {
        return count(self::usages($record));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSavedBlocks::route('/'),
            'create' => CreateSavedBlock::route('/create'),
            'edit' => EditSavedBlock::route('/{record}/edit'),
        ];
    }
}

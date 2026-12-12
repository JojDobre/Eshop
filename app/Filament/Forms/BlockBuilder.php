<?php

namespace App\Filament\Forms;

use App\Core\Blocks\BlockType;
use App\Core\Blocks\BlockTypes;
use App\Core\Blocks\SectionPresets;
use App\Core\Content\ContentLocale;
use App\Filament\Forms\Components\BlockList;
use App\Models\SavedBlock;
use Filament\Actions\Action;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * Skladanie stránky z blokov (banner, produkty, text…) – typy blokov registrujú jadro a moduly.
 *
 * Každý blok má navyše voľbu zobrazenia podľa zariadenia a dá sa uložiť do knižnice uložených sekcií.
 * Pod blokmi je tlačidlo na vloženie hotovej šablóny sekcie.
 */
final class BlockBuilder
{
    public const VISIBILITY = ['all', 'desktop', 'mobile'];

    /** Úchyt na presun bloku (šesť bodiek). */
    private const GRIP_ICON = '<svg class="fi-icon fi-size-sm" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><circle cx="7" cy="5" r="1.4"/><circle cx="13" cy="5" r="1.4"/><circle cx="7" cy="10" r="1.4"/><circle cx="13" cy="10" r="1.4"/><circle cx="7" cy="15" r="1.4"/><circle cx="13" cy="15" r="1.4"/></svg>';

    /**
     * @param  list<string>  $exclude  Typy blokov, ktoré sa nedajú pridať (napr. sekcia v sekcii).
     */
    public static function make(string $name = 'blocks', array $exclude = [], bool $presets = true): BlockList
    {
        $types = array_diff_key(app(BlockTypes::class)->all(), array_flip($exclude));

        return BlockList::make($name)
            ->hiddenLabel()
            ->blocks(array_values(array_map(
                fn (BlockType $type) => Block::make($type->key)
                    ->label(fn () => ($type->label)())
                    ->icon($type->icon)
                    ->schema([...($type->schema)(), self::visibility()]),
                $types,
            )))
            ->summaryUsing(fn (array $data, string $type) => self::summary($data, $types[$type] ?? null))
            ->addActionLabel(__('admin.blocks.add'))
            ->addAction(fn (Action $action) => $action->icon(Heroicon::Plus)->color('gray')->outlined())
            ->blockPickerColumns(2)
            ->collapsible()
            // Bloky sú predvolene zbalené do riadkov s názvom a začiatkom textu (ako v návrhu).
            ->collapsed(fn (string $operation) => $operation === 'edit')
            ->blockNumbers(false)
            ->cloneable()
            ->reorderable()
            ->reorderAction(fn (Action $action) => $action->icon(new HtmlString(self::GRIP_ICON)))
            ->extraItemActions(in_array('saved', $exclude, true) ? [] : [self::saveToLibraryAction()])
            ->footerActions([
                ...($presets ? [self::insertPresetAction(in_array('section', $exclude, true))] : []),
                ...(isset($types['saved']) ? [self::insertSavedAction()] : []),
            ]);
    }

    /**
     * Krátky popis bloku v riadku: vlastný popis typu (napr. názov formulára), inak začiatok nadpisu alebo textu.
     *
     * @param  array<string, mixed>  $data
     */
    public static function summary(array $data, ?BlockType $type = null): ?string
    {
        $summary = $type?->summary !== null ? ($type->summary)($data) : null;

        if (filled($summary)) {
            return $summary;
        }

        $label = self::itemLabel('', $data);

        return $label === '' ? null : ltrim($label, ' ·');
    }

    /**
     * Názov bloku v zbalenom riadku: typ a začiatok textu („Text · Zima je pre prepelice…“).
     *
     * @param  array<string, mixed>|null  $state
     */
    public static function itemLabel(string $type, ?array $state): string
    {
        $data = is_array($state['data'] ?? null) ? $state['data'] : ($state ?? []);
        $summary = collect(['heading', 'title', 'name', 'content', 'text', 'body'])
            ->map(fn (string $key) => self::plainText($data[$key] ?? null))
            ->first(fn (string $value) => $value !== '');

        if ($summary === null) {
            return $type;
        }

        return $type.' · '.Str::limit($summary, 60);
    }

    /**
     * Čistý text z HTML alebo z dokumentu editora (JSON) – riadky oddelené čiarkou.
     */
    private static function plainText(mixed $value): string
    {
        if (is_array($value)) {
            $parts = [];
            array_walk_recursive($value, function ($item, $key) use (&$parts): void {
                if ($key === 'text' && is_string($item)) {
                    $parts[] = $item;
                }
            });
            $value = implode(', ', $parts);
        }

        if (! is_string($value)) {
            return '';
        }

        $value = preg_replace('~<br\s*/?>|</(p|h[1-6]|li|div)>~i', ', ', $value);
        $value = html_entity_decode(strip_tags((string) $value));
        $value = preg_replace('/\s+/u', ' ', $value);

        return trim(preg_replace('/(\s*,\s*)+/u', ', ', (string) $value), ' ,');
    }

    /** Sekcia „Bloky“ do formulára stránky alebo kategórie. */
    public static function section(string $description): Section
    {
        return Section::make(__('admin.blocks.section'))->description($description)->collapsed()->schema([self::make()]);
    }

    /** Zobrazenie bloku podľa zariadenia (predvolene všade). */
    public static function visibility(): Select
    {
        return Select::make('visibility')
            ->label(__('admin.blocks.visibility'))
            ->inlineLabel()
            ->extraFieldWrapperAttributes(['class' => 'admin-block-visibility'])
            ->selectablePlaceholder(false)
            ->default('all')
            ->options(collect(self::VISIBILITY)->mapWithKeys(fn (string $value) => [$value => __('admin.blocks.visibility_'.$value)])->all());
    }

    /**
     * Uloží blok do knižnice uložených sekcií a voliteľne ho nahradí odkazom (úprava na jednom mieste).
     */
    private static function saveToLibraryAction(): Action
    {
        return Action::make('saveToLibrary')
            ->label(__('admin.saved_blocks.save'))
            ->tooltip(__('admin.saved_blocks.save'))
            ->icon(Heroicon::OutlinedBookmark)
            ->iconButton()
            ->color('gray')
            ->size('sm')
            ->visible(fn (array $arguments, Builder $component) => (($component->getRawState()[$arguments['item'] ?? ''] ?? [])['type'] ?? null) !== 'saved')
            ->modalHeading(__('admin.saved_blocks.save'))
            ->modalDescription(__('admin.saved_blocks.save_help'))
            ->schema([
                TextInput::make('name')->label(__('admin.saved_blocks.name'))->required()->maxLength(120),
                Toggle::make('replace')->label(__('admin.saved_blocks.replace'))->helperText(__('admin.saved_blocks.replace_help'))->default(true),
            ])
            ->action(function (array $arguments, array $data, Builder $component): void {
                $uuid = (string) $arguments['item'];
                $items = $component->getRawState();
                $type = (string) ($items[$uuid]['type'] ?? '');

                if ($type === '') {
                    return;
                }

                $saved = new SavedBlock(['name' => $data['name']]);
                $saved->setTranslation('blocks', app(ContentLocale::class)->default(), [['type' => $type, 'data' => $component->getItemState($uuid)]]);
                $saved->save();

                if ($data['replace'] ?? false) {
                    $items[$uuid] = ['type' => 'saved', 'data' => []];
                    $component->rawState($items);
                    $component->getChildSchema($uuid)->fill(['saved_block_id' => $saved->id, 'visibility' => 'all']);
                    $component->callAfterStateUpdated();
                }

                Notification::make()->success()->title(__('admin.saved_blocks.saved', ['name' => $saved->name]))->send();
            });
    }

    /**
     * Vloží blok „Uložená sekcia“ s vybranou sekciou z knižnice.
     */
    private static function insertSavedAction(): Action
    {
        return Action::make('insertSavedBlock')
            ->label(__('admin.blocks.insert_saved'))
            ->icon(Heroicon::OutlinedRectangleStack)
            ->color('gray')
            ->outlined()
            ->modalHeading(__('admin.blocks.insert_saved'))
            ->modalDescription(__('admin.blocks.insert_saved_help'))
            ->modalSubmitActionLabel(__('admin.section_presets.insert_submit'))
            ->modalWidth('md')
            ->schema([
                Select::make('saved_block_id')->label(__('admin.blocks.insert_saved_field'))->required()->searchable()
                    ->options(fn () => SavedBlock::query()->orderBy('name')->pluck('name', 'id')->all()),
            ])
            ->action(function (array $data, Builder $component): void {
                $uuid = (string) Str::uuid();
                $items = $component->getRawState() ?? [];
                $items[$uuid] = ['type' => 'saved', 'data' => []];
                $component->rawState($items);
                $component->getChildSchema($uuid)->fill(['saved_block_id' => (int) $data['saved_block_id'], 'visibility' => 'all']);
                $component->callAfterStateUpdated();
            });
    }

    /**
     * Vloží hotovú šablónu sekcie (bloky s ukážkovými textmi, ktoré si správca upraví).
     */
    private static function insertPresetAction(bool $withoutSections): Action
    {
        return Action::make('insertSectionPreset')
            ->label(__('admin.section_presets.insert'))
            ->icon(Heroicon::OutlinedSquares2x2)
            ->color('gray')
            ->outlined()
            ->modalHeading(__('admin.section_presets.insert'))
            ->modalDescription(__('admin.section_presets.help'))
            ->modalSubmitActionLabel(__('admin.section_presets.insert_submit'))
            ->modalWidth('2xl')
            ->schema([
                Radio::make('preset')->hiddenLabel()->required()->columns(['default' => 1, 'sm' => 2])
                    ->options(fn () => SectionPresets::options($withoutSections)),
            ])
            ->action(function (array $data, Builder $component) use ($withoutSections): void {
                $blocks = SectionPresets::blocks((string) $data['preset'], $withoutSections);
                foreach ($blocks as $block) {
                    if ($component->getBlock($block['type']) === null) {
                        continue;
                    }

                    $uuid = (string) Str::uuid();
                    $items = $component->getRawState() ?? [];
                    $items[$uuid] = ['type' => $block['type'], 'data' => []];
                    $component->rawState($items);
                    $component->getChildSchema($uuid)->fill($block['data']);
                }

                $component->callAfterStateUpdated();
            });
    }
}

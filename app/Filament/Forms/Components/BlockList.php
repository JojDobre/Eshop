<?php

namespace App\Filament\Forms\Components;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Filament\Support\Icons\Heroicon;
use Filament\Support\View\ComponentAttributeBag as FilamentComponentAttributeBag;
use Illuminate\Support\Js;

use function Filament\Support\generate_icon_html;

/**
 * Bloky obsahu ako kompaktné riadky (podľa návrhu administrácie).
 *
 * Riadok: úchyt na presun, farebná ikona typu, názov a krátky popis, štítok zobrazenia,
 * oko na skrytie bloku a menu „…“ s ďalšími akciami. Po kliknutí sa riadok rozbalí na formulár.
 * Pod blokmi sú tri tlačidlá: pridať blok, vložiť hotovú sekciu, vložiť uloženú sekciu.
 */
class BlockList extends Builder
{
    /** Farba dlaždice s ikonou podľa typu bloku. */
    private const TONES = [
        'banner' => 'violet', 'image' => 'violet', 'gallery' => 'violet', 'video' => 'violet', 'image_text' => 'violet',
        'form' => 'green', 'cta' => 'green', 'buttons' => 'green',
        'html' => 'orange',
        'saved' => 'purple', 'section' => 'purple',
        'products' => 'blue', 'categories' => 'blue', 'blog_posts' => 'blue',
        'benefits' => 'teal', 'feature' => 'teal', 'faq' => 'teal',
    ];

    /** @var (callable(array<string, mixed>, string): ?string)|null */
    protected $summaryUsing = null;

    /** @var list<string> */
    protected array $footerActionNames = [];

    /** Krátky popis bloku v riadku (napr. začiatok textu). */
    public function summaryUsing(callable $callback): static
    {
        $this->summaryUsing = $callback;

        return $this;
    }

    /**
     * Akcie zobrazené ako tlačidlá vedľa „Pridať blok“.
     *
     * @param  list<Action>  $actions
     */
    public function footerActions(array $actions): static
    {
        $this->registerActions($actions);
        $this->footerActionNames = array_map(fn (Action $action) => $action->getName(), $actions);

        return $this;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->registerActions([fn (BlockList $component): Action => $component->getToggleHiddenAction()]);
        $this->extraAttributes(['class' => 'admin-block-list'], merge: true);
    }

    /** Oko v riadku: skryje alebo zobrazí blok v obchode (pole „hidden“ bloku). */
    public function getToggleHiddenAction(): Action
    {
        return Action::make('toggleHidden')
            ->label(__('admin.blocks.hidden'))
            ->icon(Heroicon::OutlinedEye)
            ->iconButton()
            ->color('gray')
            ->size('sm')
            ->action(function (array $arguments, BlockList $component): void {
                $items = $component->getRawState() ?? [];
                $key = (string) ($arguments['item'] ?? '');

                if (! isset($items[$key])) {
                    return;
                }

                $items[$key]['data']['hidden'] = ! (bool) ($items[$key]['data']['hidden'] ?? false);
                $component->rawState($items);
                $component->callAfterStateUpdated();
            });
    }

    /** @param  array<string, mixed>  $data */
    protected function summaryFor(array $data, string $type): ?string
    {
        return $this->summaryUsing ? ($this->summaryUsing)($data, $type) : null;
    }

    public function toEmbeddedHtml(): string
    {
        $items = array_filter($this->getItems(), static fn (Schema $item): bool => $item->getParentComponent() instanceof Block);

        $addAction = $this->getAction($this->getAddActionName());
        $cloneAction = $this->getAction($this->getCloneActionName());
        $deleteAction = $this->getAction($this->getDeleteActionName());
        $moveDownAction = $this->getAction($this->getMoveDownActionName());
        $moveUpAction = $this->getAction($this->getMoveUpActionName());
        $reorderAction = $this->getAction($this->getReorderActionName());
        $toggleHiddenAction = $this->getAction('toggleHidden');
        $extraItemActions = $this->getExtraItemActions();

        $isReorderable = $this->isReorderableWithDragAndDrop() && $reorderAction->isVisible();
        $persistCollapsed = $this->shouldPersistCollapsed();
        $key = $this->getKey();
        $id = $this->getId();
        $itemCount = count($items);
        $itemIndex = 0;

        $outerAttributes = (new FilamentComponentAttributeBag)
            ->merge($this->getExtraAttributes(), escape: false)
            ->merge($this->getAlpineAttributes($items), escape: false)
            ->merge(['aria-labelledby' => "{$id}-label", 'id' => $id, 'role' => 'group'], escape: false)
            ->class(['fi-fo-builder', 'fi-collapsible']);

        ob_start(); ?>

        <div <?= $outerAttributes->toHtml() ?>>
            <span wire:ignore x-ref="reorderStatus" class="fi-sr-only" role="status" aria-live="polite" aria-atomic="true"></span>

            <?php if ($itemCount) { ?>
                <ul x-sortable x-ref="reorderItems" data-sortable-animation-duration="<?= e($this->getReorderAnimationDuration()) ?>" x-on:end.stop="reorder" class="fi-fo-builder-items">
                    <?php foreach ($items as $itemKey => $item) {
                        /** @var Block $block */
                        $block = $item->getParentComponent();
                        $itemIndex++;
                        $state = $item->getRawState();
                        $data = is_array($state['data'] ?? null) ? $state['data'] : (is_array($state) ? $state : []);
                        $isHidden = (bool) ($data['hidden'] ?? false);
                        $visibility = (string) ($data['visibility'] ?? 'all');
                        $summary = $this->summaryFor($data, $block->getName());
                        $tone = self::TONES[$block->getName()] ?? 'gray';

                        $menu = [];
                        $itemMoveUp = $moveUpAction(['item' => $itemKey]);
                        $itemMoveUp->disabled($itemIndex === 1 || $itemMoveUp->isDisabled());
                        $itemMoveDown = $moveDownAction(['item' => $itemKey]);
                        $itemMoveDown->disabled($itemIndex === $itemCount || $itemMoveDown->isDisabled());

                        foreach ([$itemMoveUp, $itemMoveDown, $cloneAction(['item' => $itemKey])] as $action) {
                            if ($action->isVisible()) {
                                $menu[] = $action->grouped();
                            }
                        }

                        foreach ($extraItemActions as $extraAction) {
                            $extraAction = $extraAction(['item' => $itemKey]);
                            if ($extraAction->isVisible()) {
                                $menu[] = $extraAction->grouped();
                            }
                        }

                        $itemDelete = $deleteAction(['item' => $itemKey]);
                        if ($this->isDeletable() && $itemDelete->isVisible()) {
                            $menu[] = $itemDelete->grouped();
                        }

                        $itemToggleHidden = $toggleHiddenAction(['item' => $itemKey])
                            ->icon($isHidden ? Heroicon::OutlinedEyeSlash : Heroicon::OutlinedEye)
                            ->label(__($isHidden ? 'admin.blocks.show' : 'admin.blocks.hidden'))
                            ->tooltip(__($isHidden ? 'admin.blocks.show' : 'admin.blocks.hidden'));
                        ?>

                        <li
                            wire:ignore.self
                            wire:key="<?= e($item->getLivewireKey()) ?>.item"
                            x-data="item(<?= Js::from([
                                'isCollapsed' => $this->isCollapsed($item),
                                'collapseKey' => $persistCollapsed ? "filament:builder:collapsed:{$key}-{$itemKey}" : null,
                            ]) ?>)"
                            x-on:builder-expand.window="expandFromEvent"
                            x-on:builder-collapse.window="collapseFromEvent"
                            x-on:expand="expand"
                            x-sortable-item="<?= e($itemKey) ?>"
                            <?= $block->getExtraAttributeBag()->class([
                                'fi-fo-builder-item fi-fo-builder-item-has-header admin-block-row',
                            ])->toHtml() ?>
                            x-bind:class="itemClasses"
                        >
                            <div x-on:click.stop="toggleCollapsed" class="fi-fo-builder-item-header admin-block-row-head<?= $isHidden ? ' is-hidden' : '' ?>">
                                <?php if ($isReorderable) { ?>
                                    <span class="admin-block-row-drag" x-on:click.stop>
                                        <?= $reorderAction->extraAttributes(['x-sortable-handle' => true], merge: true)->toHtml() ?>
                                    </span>
                                <?php } ?>

                                <span class="admin-block-row-icon admin-tone-<?= e($tone) ?>">
                                    <?= filled($block->getIcon()) ? generate_icon_html($block->getIcon())?->toHtml() : '' ?>
                                </span>

                                <span class="admin-block-row-text">
                                    <span class="admin-block-row-title"><?= e($block->getLabel()) ?></span>
                                    <?php if (filled($summary)) { ?>
                                        <span class="admin-block-row-summary"><?= e($summary) ?></span>
                                    <?php } ?>
                                </span>

                                <?php if ($visibility !== 'all') { ?>
                                    <span class="admin-block-row-badge"><?= e(__('admin.blocks.visibility_short_'.$visibility)) ?></span>
                                <?php } ?>
                                <?php if ($isHidden) { ?>
                                    <span class="admin-block-row-badge"><?= e(__('admin.blocks.hidden_badge')) ?></span>
                                <?php } ?>

                                <span class="admin-block-row-actions" x-on:click.stop>
                                    <?= $itemToggleHidden->toHtml() ?>
                                    <?php if ($menu !== []) { ?>
                                        <?= ActionGroup::make($menu)
                                        ->label(__('admin.blocks.more'))
                                        ->icon(Heroicon::EllipsisHorizontal)
                                        ->iconButton()
                                        ->color('gray')
                                        ->size('sm')
                                        ->dropdownPlacement('bottom-end')
                                        ->toHtml() ?>
                                    <?php } ?>
                                </span>
                            </div>

                            <div x-show="! isCollapsed" class="fi-fo-builder-item-content">
                                <?= $item->toHtml() ?>
                            </div>
                        </li>
                    <?php } ?>
                </ul>
            <?php } ?>

            <div class="admin-block-list-footer">
                <?php if ($this->isAddable() && $addAction->isVisible()) { ?>
                    <?= $this->generateBlockPickerHtml(
                        action: $addAction,
                        blocks: $this->getBlockPickerBlocks(),
                        key: $key,
                        triggerHtml: $addAction->toHtml(),
                        actionAlignment: Alignment::Start,
                        columns: $this->getBlockPickerColumns(),
                        width: $this->getBlockPickerWidth(),
                    ) ?>
                <?php } ?>

                <?php foreach ($this->footerActionNames as $name) {
                    $action = $this->getAction($name);
                    if ($action?->isVisible()) { ?>
                        <?= $action->toHtml() ?>
                    <?php }
                    } ?>
            </div>

            <?= $this->getReorderingDescriptionHtml($items) ?>
        </div>

        <?php return $this->wrapEmbeddedHtml(ob_get_clean(), labelTag: 'div');
    }
}

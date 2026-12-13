<?php

namespace App\Filament\Pages\Settings;

use App\Core\Features\FeatureToggles;
use App\Core\Features\ShopSize;
use App\Core\Modules\ModuleManager;
use App\Filament\AdminGroup;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use Throwable;
use UnitEnum;

/**
 * Všetky funkcie obchodu, ktoré sa dajú zapnúť a vypnúť, na jednom mieste.
 * Vypnutím sa nič nemaže – nastavenia aj dáta ostanú pre opätovné zapnutie.
 */
class ManageFeatures extends Page implements HasSchemas
{
    use InteractsWithSchemas;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'settings/features';

    protected string $view = 'filament.pages.settings.features';

    /** @var array<string, mixed> */
    public ?array $data = [];

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminGroup::Settings;
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.features.title');
    }

    public function getTitle(): string
    {
        return __('admin.features.title');
    }

    /** Na telefóne kratší podnadpis (F-M-Funkcie). */
    public function getSubheading(): string|Htmlable|null
    {
        return new HtmlString('<span class="admin-mobile-hidden">'.e(__('admin.features.intro').' '.__('admin.features.size.current', ['size' => __('admin.features.size.sizes.'.app(ShopSize::class)->current())])).'</span>'
            .'<span class="admin-mobile-only">'.e(__('admin.features.intro_short')).'</span>');
    }

    /**
     * Zmena veľkosti obchodu: najprv prehľad, čo sa zapne a vypne, potom uloženie.
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('headerSave')
                ->label(__('admin.features.save'))
                // Telefón (F-M-Funkcie): plávajúce tlačidlo dole.
                ->extraAttributes(['class' => 'admin-floating-mobile'])
                ->action(fn () => $this->save()),
        ];
    }

    /** Karty veľkosti obchodu nad funkciami – klik na kartu otvorí prehľad zmien. */
    public function sizeCards(): array
    {
        $current = app(ShopSize::class)->current();

        return collect([...ShopSize::SIZES, ShopSize::CUSTOM])->map(fn (string $size) => [
            'key' => $size,
            'label' => __('admin.features.size.sizes.'.$size),
            'description' => __('admin.features.size.short.'.$size),
            'active' => $size === $current,
            'selectable' => $size !== ShopSize::CUSTOM,
        ])->all();
    }

    public function changeSizeAction(): Action
    {
        return Action::make('changeSize')
            ->label(__('admin.features.size.change'))
            ->icon(Heroicon::OutlinedSquare3Stack3d)
            ->modalDescription(__('admin.features.size.help'))
            ->modalSubmitActionLabel(__('admin.features.size.apply'))
            ->fillForm(fn (array $arguments) => ['size' => $arguments['size'] ?? app(ShopSize::class)->stored() ?? 'small'])
            ->schema([
                Select::make('size')->label(__('admin.features.size.label'))
                    ->options(collect(ShopSize::SIZES)->mapWithKeys(fn ($size) => [$size => __('admin.features.size.sizes.'.$size)])->all())
                    ->required()->selectablePlaceholder(false)->native(false)->live(),
                Text::make(fn (Get $get) => self::changesSummary((string) $get('size'))),
            ])
            ->action(function (array $data): void {
                $errors = app(ShopSize::class)->apply($data['size']);

                foreach ($errors as $error) {
                    Notification::make()->warning()->title(__('admin.features.error'))->body($error)->persistent()->send();
                }

                Notification::make()->success()->title(__('admin.features.size.applied'))->send();
                $this->redirect(static::getUrl());
            });
    }

    private static function changesSummary(string $size): HtmlString
    {
        if (! in_array($size, ShopSize::SIZES, true)) {
            return new HtmlString('');
        }

        $changes = app(ShopSize::class)->changes($size);

        if ($changes['enable'] === [] && $changes['disable'] === []) {
            return new HtmlString(e(__('admin.features.size.no_changes')));
        }

        $list = fn (string $title, array $items) => $items === [] ? '' : '<p style="margin-top: .5rem;"><strong>'.e($title).'</strong></p><ul style="list-style: disc; padding-left: 1.25rem;">'
            .implode('', array_map(fn ($item) => '<li>'.e($item).'</li>', $items)).'</ul>';

        return new HtmlString($list(__('admin.features.size.will_enable'), $changes['enable']).$list(__('admin.features.size.will_disable'), $changes['disable']));
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('settings.manage') ?? false;
    }

    public function mount(): void
    {
        $this->form->fill($this->currentState());
    }

    public function form(Schema $schema): Schema
    {
        $sections = [];

        foreach (app(FeatureToggles::class)->grouped() as $group) {
            $sections[] = Section::make($group['label'])->extraAttributes(['class' => 'admin-feature-list'])->schema(array_map(
                fn ($toggle) => Toggle::make('features.'.self::field($toggle->key))
                    ->label(($toggle->label)())
                    ->helperText(function () use ($toggle) {
                        $url = $toggle->settingsUrl ? ($toggle->settingsUrl)() : null;
                        $text = e(($toggle->description)());

                        return new HtmlString($url ? $text.' <a href="'.e($url).'" class="fi-link">'.e(__('admin.features.settings')).'</a>' : $text);
                    }),
                $group['toggles'],
            ));
        }

        $manager = app(ModuleManager::class);
        $modules = collect($manager->all())->reject(fn ($module) => $module->core);
        $title = fn (string $name) => $manager->find($name)?->title() ?? $name;
        $chip = fn (string $label, array $names) => $names === [] ? '' : ' <span class="admin-chip">'.e($label.': '.implode(', ', array_map($title, $names))).'</span>';

        return $schema->statePath('data')->components([
            Grid::make(['default' => 1, 'lg' => 2])->schema([
                Group::make($sections),
                $modules->isEmpty() ? Group::make([]) : Section::make(__('admin.features.modules'))->description(__('admin.features.modules_help'))
                    ->extraAttributes(['class' => 'admin-feature-list'])
                    ->schema($modules->map(fn ($module) => Toggle::make('modules.'.$module->name)
                        ->label(new HtmlString(e($module->title())
                            .$chip(__('admin.features.required_by'), collect($manager->all())->filter(fn ($other) => isset($other->requiredModules[$module->name]) && ! $other->core)->keys()->values()->all())
                            .$chip(__('admin.features.requires'), array_values(array_filter(array_keys($module->requiredModules), fn ($name) => ! ($manager->find($name)?->core ?? false))))))
                        ->helperText($module->description()))->values()->all()),
            ]),
        ]);
    }

    public function save(): void
    {
        $state = $this->form->getState();
        $toggles = app(FeatureToggles::class);
        $errors = [];

        foreach ($toggles->grouped() as $group) {
            foreach ($group['toggles'] as $toggle) {
                $value = (bool) ($state['features'][self::field($toggle->key)] ?? false);

                if ($value !== ($toggle->isEnabled)()) {
                    try {
                        ($toggle->set)($value);
                    } catch (Throwable $e) {
                        $errors[] = ($toggle->label)().': '.$e->getMessage();
                    }
                }
            }
        }

        $modules = app(ModuleManager::class);
        $changedModules = false;

        // Najprv vypnutie (závislé moduly), potom zapnutie (závislosti).
        foreach ([false, true] as $target) {
            foreach ($state['modules'] ?? [] as $name => $enabled) {
                if ((bool) $enabled === $target && $modules->isEnabled($name) !== $target) {
                    try {
                        $target ? $modules->enable($name) : $modules->disable($name);
                        $changedModules = true;
                    } catch (Throwable $e) {
                        $errors[] = $e->getMessage();
                    }
                }
            }
        }

        foreach ($errors as $error) {
            Notification::make()->danger()->title(__('admin.features.error'))->body($error)->persistent()->send();
        }

        if ($errors === []) {
            Notification::make()->success()->title(__('admin.features.saved'))->send();
        }

        // Zmena modulov mení menu administrácie – stránka sa načíta znova.
        if ($changedModules) {
            $this->redirect(static::getUrl());

            return;
        }

        $this->form->fill($this->currentState());
    }

    protected function getFormActions(): array
    {
        return [Action::make('save')->label(__('filament-panels::resources/pages/edit-record.form.actions.save.label'))->submit('save')];
    }

    /**
     * @return array<string, mixed>
     */
    private function currentState(): array
    {
        $features = [];

        foreach (app(FeatureToggles::class)->grouped() as $group) {
            foreach ($group['toggles'] as $toggle) {
                $features[self::field($toggle->key)] = ($toggle->isEnabled)();
            }
        }

        $modules = [];

        foreach (app(ModuleManager::class)->all() as $module) {
            if (! $module->core) {
                $modules[$module->name] = app(ModuleManager::class)->isEnabled($module->name);
            }
        }

        return ['features' => $features, 'modules' => $modules];
    }

    private static function field(string $key): string
    {
        return str_replace('.', '__', $key);
    }
}

<?php

namespace Modules\Forms\Filament\Resources\Forms;

use App\Filament\AdminGroup;
use App\Filament\Tables\AdminColumns;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;
use Modules\Forms\Filament\Resources\Forms\Pages\CreateForm;
use Modules\Forms\Filament\Resources\Forms\Pages\EditForm;
use Modules\Forms\Filament\Resources\Forms\Pages\ListForms;
use Modules\Forms\Filament\Resources\Submissions\FormSubmissionResource;
use Modules\Forms\Models\Form;
use UnitEnum;

class FormResource extends Resource
{
    protected static ?string $model = Form::class;

    // Slovenčina a čeština nepíšu názvy veľkými začiatočnými písmenami každého slova.
    protected static bool $hasTitleCaseModelLabel = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static ?int $navigationSort = 15;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminGroup::Content;
    }

    public static function getModelLabel(): string
    {
        return __('forms::admin.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('forms::admin.plural');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('forms.manage') ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        $t = fn (string $key) => __('forms::admin.'.$key);

        return $schema->columns(3)->components([
            View::make('forms::filament.mobile-tabs')->columnSpanFull(),
            Section::make($t('fields'))->description($t('fields_help'))->columnSpan(2)->extraAttributes(['class' => 'admin-form-tab-fields'])->schema([
                TextInput::make('name')->label($t('form_name'))->required()->maxLength(160),
                Repeater::make('fields')->hiddenLabel()
                    ->schema([
                        TextInput::make('label')->label($t('field_label'))->required()->maxLength(120)->live(onBlur: true),
                        Select::make('type')->label($t('field_type'))->required()->default('text')->live()->selectablePlaceholder(false)
                            ->options(collect(Form::TYPES)->mapWithKeys(fn (string $type) => [$type => $t('types.'.$type)])->all()),
                        TextInput::make('placeholder')->label($t('placeholder'))->maxLength(120)->columnSpanFull()
                            ->visible(fn (Get $get) => ! in_array($get('type'), ['select', 'checkbox', 'date'], true)),
                        Textarea::make('options')->label($t('options'))->helperText($t('options_help'))->rows(4)->columnSpanFull()->live(onBlur: true)
                            ->visible(fn (Get $get) => $get('type') === 'select')->required(fn (Get $get) => $get('type') === 'select'),
                        ToggleButtons::make('width')->label($t('field_width'))->default('full')->inline()->grouped()->live()
                            ->options(['half' => $t('width_half'), 'full' => $t('width_full')]),
                        Toggle::make('required')->label($t('required'))->inline(false)->live(),
                    ])
                    ->columns(2)
                    ->reorderable()->collapsible()
                    ->collapsed(fn (string $operation) => $operation === 'edit')
                    ->itemLabel(fn (array $state) => self::fieldRow($state))
                    ->extraAttributes(['class' => 'admin-form-fields'])
                    ->addActionLabel($t('add_field'))
                    ->minItems(1)
                    ->defaultItems(1),
            ]),
            Grid::make(1)->columnSpan(1)->schema([
                Section::make($t('settings'))->description($t('settings_help'))->extraAttributes(['class' => 'admin-form-tab-settings'])->schema([
                    Toggle::make('is_active')->label($t('is_active'))->helperText($t('is_active_help'))->default(true),
                    TextInput::make('recipient')->label($t('recipient'))->helperText($t('recipient_help'))->email()->maxLength(255),
                    TextInput::make('submit_label')->label($t('submit_label'))->placeholder(__('forms::shop.submit'))->maxLength(60)->live(onBlur: true),
                    Textarea::make('success_message')->label($t('success_message'))->placeholder(__('forms::shop.sent'))->rows(3)->maxLength(500),
                ]),
                Section::make($t('preview'))->description($t('preview_help'))->extraAttributes(['class' => 'admin-form-tab-preview'])->schema([
                    View::make('forms::filament.preview')->viewData(fn (Get $get) => [
                        'fields' => Form::normalizeFields((array) $get('fields')),
                        'submit' => filled($get('submit_label')) ? $get('submit_label') : __('forms::shop.submit'),
                    ]),
                ]),
            ]),
        ]);
    }

    /** Popis poľa v zbalenom zozname: „Meno *“ · typ · šírka. */
    public static function fieldLabel(array $state): ?string
    {
        $label = trim((string) ($state['label'] ?? ''));

        if ($label === '') {
            return null;
        }

        $t = fn (string $key) => __('forms::admin.'.$key);

        return collect([
            $label.(($state['required'] ?? false) ? ' *' : ''),
            $t('types.'.(in_array($state['type'] ?? null, Form::TYPES, true) ? $state['type'] : 'text')),
            ($state['width'] ?? 'full') === 'half' ? $t('width_half') : $t('width_full'),
        ])->implode(' · ');
    }

    /** Riadok poľa ako v návrhu F-WebFormular: ikona druhu, názov s hviezdičkou, druh a ukážka, šírka vpravo. */
    public static function fieldRow(array $state): ?HtmlString
    {
        $label = trim((string) ($state['label'] ?? ''));

        if ($label === '') {
            return null;
        }

        $t = fn (string $key) => __('forms::admin.'.$key);
        $type = in_array($state['type'] ?? null, Form::TYPES, true) ? $state['type'] : 'text';
        $icon = match ($type) {
            'email' => Heroicon::OutlinedEnvelope,
            'tel' => Heroicon::OutlinedPhone,
            'textarea' => Heroicon::OutlinedBars3BottomLeft,
            'select' => Heroicon::OutlinedChevronDown,
            'checkbox' => Heroicon::OutlinedCheck,
            'date' => Heroicon::OutlinedCalendar,
            'number' => Heroicon::OutlinedHashtag,
            default => Heroicon::OutlinedPencilSquare,
        };
        $sub = collect([$t('types.'.$type), trim((string) ($state['placeholder'] ?? ''))])->filter()->implode(' · ');

        return new HtmlString('<span class="admin-field-row">'
            .'<span class="admin-field-row-icon">'.\Filament\Support\generate_icon_html($icon)?->toHtml().'</span>'
            .'<span class="admin-field-row-text"><strong>'.e($label).(($state['required'] ?? false) ? ' <em>*</em>' : '').'</strong>'
            .'<small>'.e($sub).'</small></span>'
            .'<span class="admin-field-row-width">'.e(($state['width'] ?? 'full') === 'half' ? $t('width_half_short') : $t('width_full_short')).'</span>'
            .'</span>');
    }

    /** Počet polí formulára (v aktuálnom jazyku). */
    public static function fieldCount(Form $form): int
    {
        return count($form->formFields());
    }

    public static function table(Table $table): Table
    {
        $t = fn (string $key, array $replace = []) => __('forms::admin.'.$key, $replace);

        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount([
                'submissions',
                'submissions as unread_count' => fn (Builder $query) => $query->whereNull('read_at'),
            ]))
            ->columns([
                AdminColumns::iconTile(Heroicon::OutlinedDocumentText, 'green'),
                TextColumn::make('name')->label($t('form'))->weight('medium')->searchable()
                    ->description(fn (Form $record) => trans_choice('forms::admin.fields_count', self::fieldCount($record), ['count' => self::fieldCount($record)])
                        .' · '.($record->recipient ?: $t('shop_email'))),
                TextColumn::make('submissions_count')->label($t('submissions_sent'))->extraCellAttributes(['data-mobile' => 'hidden'])
                    ->formatStateUsing(fn (Form $record) => new HtmlString(e((string) $record->submissions_count)
                        .($record->unread_count > 0 ? ' <span class="admin-pill is-info">'.e(trans_choice('forms::admin.new_count', $record->unread_count, ['count' => $record->unread_count])).'</span>' : ''))),
                ToggleColumn::make('is_active')->label($t('status'))
                    // Popis stavu vedľa prepínača (Aktívny / Vypnutý) – text sa zobrazí cez CSS podľa stavu.
                    ->extraAttributes(['class' => 'admin-toggle-state', 'data-on' => $t('active'), 'data-off' => $t('inactive')])
                    ->extraCellAttributes(['data-mobile' => 'hidden']),
                // Telefón: zelená dlaždica (sivá pri vypnutom), počet správ a nové alebo „vypnutý“ (F-M-WebFormulare).
                AdminColumns::mobileRow(
                    tile: fn (Form $record) => [...($record->is_active ? ['bg' => '#ecfdf3', 'fg' => '#16a34a'] : ['bg' => '#f1f2f5', 'fg' => '#9ca3af']),
                        'icon' => \Filament\Support\generate_icon_html(Heroicon::OutlinedDocumentText)?->toHtml()],
                    title: fn (Form $record) => $record->name,
                    meta: fn (Form $record) => collect([
                        trans_choice('forms::admin.messages_count', (int) $record->submissions_count, ['count' => (int) $record->submissions_count]),
                        ! $record->is_active ? mb_strtolower($t('inactive')) : null,
                        $record->is_active && $record->unread_count > 0 ? trans_choice('forms::admin.new_count', $record->unread_count, ['count' => $record->unread_count]) : null,
                    ])->filter()->implode(' · '),
                ),
            ])
            ->searchPlaceholder($t('search'))
            ->recordUrl(fn (Form $record) => self::getUrl('edit', ['record' => $record]))
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    Action::make('submissions')->label($t('submissions'))->icon(Heroicon::OutlinedInbox)
                        ->url(fn (Form $record) => FormSubmissionResource::getUrl('index', ['filters' => ['form_id' => ['value' => $record->id]]])),
                    DeleteAction::make(),
                ])->icon(Heroicon::EllipsisHorizontal)->color('gray'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListForms::route('/'),
            'create' => CreateForm::route('/create'),
            'edit' => EditForm::route('/{record}/edit'),
        ];
    }

    /** V menu pod položkou „FormSubmissionResource“ (zobrazí sa po jej otvorení), aby bolo hlavné menu krátke. */
    public static function getNavigationParentItem(): ?string
    {
        return FormSubmissionResource::getNavigationLabel();
    }
}

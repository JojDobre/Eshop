{{-- Import dát v štyroch krokoch: súbor → priradenie stĺpcov → kontrola → import. --}}
<x-filament-panels::page>
    @php
        $import = $this->import;
        $step = $this->currentStep();
        $t = fn (string $key, array $replace = []) => __('transfer::admin.import.'.$key, $replace);
    @endphp

    <ol class="admin-stepper">
        @foreach (['file_step', 'mapping', 'check', 'import_step'] as $index => $label)
            <li @class(['is-done' => $index + 1 < $step, 'is-current' => $index + 1 === $step])>
                <span class="admin-stepper-dot">
                    @if ($index + 1 < $step)
                        {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::Check) }}
                    @else
                        {{ $index + 1 }}
                    @endif
                </span>
                {{ $t($label) }}
            </li>
        @endforeach
    </ol>

    @if (! $import)
        <form wire:submit="upload" class="admin-import-upload">
            {{ $this->form }}
            <div><x-filament::button type="submit">{{ $t('continue') }}</x-filament::button></div>
        </form>
    @elseif ($import->status === 'mapping')
        <div class="admin-report-layout">
            <section class="admin-report-card">
                @if ($step === 2)
                    <header class="admin-report-head">
                        <div>
                            <h2>{{ $t('mapping') }}</h2>
                            <p>{{ $t('mapping_summary', ['rows' => $import->total_rows, 'mapped' => count(array_filter($mapping)), 'total' => count($mapping)]) }}</p>
                        </div>
                    </header>
                    <div class="admin-report-table-wrap">
                        <table class="admin-report-table admin-mapping-table">
                            <thead>
                                <tr>
                                    <th>{{ $t('file_column') }}</th>
                                    <th aria-hidden="true"></th>
                                    <th>{{ $t('shop_field') }}</th>
                                    <th aria-hidden="true"></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($mapping as $column => $field)
                                    <tr wire:key="map-{{ md5($column) }}">
                                        <td>
                                            <code>{{ $column }}</code>
                                            @if (filled($this->examples[$column] ?? null))
                                                <small>{{ $t('example', ['value' => \Illuminate\Support\Str::limit($this->examples[$column], 40)]) }}</small>
                                            @endif
                                        </td>
                                        <td class="admin-mapping-arrow" aria-hidden="true">{{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::ArrowRight) }}</td>
                                        <td>
                                            <x-filament::input.wrapper>
                                                <x-filament::input.select wire:model.live="mapping.{{ $column }}" :aria-label="$column">
                                                    <option value="">{{ $t('skip') }}</option>
                                                    @foreach ($this->fields as $key => $label)
                                                        <option value="{{ $key }}">{{ $label }}</option>
                                                    @endforeach
                                                </x-filament::input.select>
                                            </x-filament::input.wrapper>
                                        </td>
                                        <td>
                                            @if (filled($field) && ($guessed[$column] ?? null) === $field)
                                                <span class="admin-pill is-success">{{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::Check) }}{{ $t('automatic') }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <footer class="admin-report-foot">
                        <x-filament::button color="gray" wire:click="restart">{{ $t('cancel') }}</x-filament::button>
                        <x-filament::button wire:click="review" icon="heroicon-m-chevron-right" icon-position="after">{{ $t('to_review') }}</x-filament::button>
                    </footer>
                @else
                    <header class="admin-report-head">
                        <div>
                            <h2>{{ $t('preview') }}</h2>
                            <p>{{ $t('preview_help') }}</p>
                        </div>
                    </header>
                    <div class="admin-report-table-wrap">
                        <table class="admin-report-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    @foreach (array_filter($mapping) as $field)<th>{{ $this->fields[$field] ?? $field }}</th>@endforeach
                                    <th>{{ $t('check') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($this->preview as $row)
                                    <tr>
                                        <td class="admin-muted-text">{{ $row['row'] }}</td>
                                        @foreach (array_filter($mapping) as $field)<td>{{ \Illuminate\Support\Str::limit($row['data'][$field] ?? '', 40) }}</td>@endforeach
                                        <td>
                                            <span @class(['admin-pill', 'is-danger' => $row['errors'], 'is-success' => ! $row['errors']])>{{ $row['errors'] ? implode(' ', $row['errors']) : $t('ok') }}</span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <footer class="admin-report-foot">
                        <x-filament::button color="gray" wire:click="restart">{{ $t('cancel') }}</x-filament::button>
                        <span class="admin-report-foot-end">
                            <x-filament::button color="gray" wire:click="backToMapping" icon="heroicon-m-chevron-left">{{ $t('back') }}</x-filament::button>
                            <x-filament::button wire:click="start">{{ $t('start') }}</x-filament::button>
                        </span>
                    </footer>
                @endif
            </section>

            <div class="admin-report-side">
                <x-filament::section :heading="$t('file')">
                    <div class="admin-import-file">
                        <span class="admin-template-icon">{{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedDocumentText) }}</span>
                        <span class="admin-template-text">
                            <strong>{{ $import->file_name }}</strong>
                            <small>{{ trans_choice('transfer::admin.import.rows', $import->total_rows, ['count' => $import->total_rows]) }}</small>
                        </span>
                    </div>
                    <dl class="admin-summary-rows admin-import-facts">
                        <div><dt>{{ $t('importing') }}</dt><dd>{{ app(\Modules\Transfer\Imports\Importers::class)->find($import->entity)?->label() }}</dd></div>
                        <div><dt>{{ $t('existing') }}</dt><dd>{{ $t('existing_text') }}</dd></div>
                    </dl>
                </x-filament::section>
                <div class="admin-notice is-info">
                    {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedInformationCircle) }}
                    <p>{{ $t('mapping_hint') }}</p>
                </div>
            </div>
        </div>
    @else
        <x-filament::section :heading="$t('progress')">
            <div @if ($import->status === 'running') wire:poll.750ms="continueImport" @endif class="admin-import-progress">
                @php($percent = $import->total_rows ? (int) round($import->processed_rows / $import->total_rows * 100) : 100)
                <span class="admin-report-bar is-large"><i style="width: {{ $percent }}%; background: var(--primary-600)"></i></span>
                <p>{{ $t('progress_text', ['processed' => $import->processed_rows, 'total' => $import->total_rows, 'created' => $import->created_count, 'updated' => $import->updated_count]) }}</p>
                @if ($import->errors)
                    <ul class="admin-import-errors">
                        @foreach ($import->errors as $error)<li>{{ $error }}</li>@endforeach
                    </ul>
                @endif
                @if ($import->status === 'done')
                    <div><x-filament::button color="gray" wire:click="restart">{{ $t('new') }}</x-filament::button></div>
                @endif
            </div>
        </x-filament::section>
    @endif
</x-filament-panels::page>

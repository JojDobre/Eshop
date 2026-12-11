{{-- Editor súborov šablóny: stromček súborov, kód a vpravo zálohy súboru a kontrola šablóny. --}}
<x-filament-panels::page>
    <div class="admin-notice is-warning">
        {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedExclamationTriangle) }}
        <p>{{ __('admin.theme_editor.warning') }}</p>
    </div>

    <div class="admin-code-editor">
        <aside class="admin-code-files">
            <div class="admin-code-files-head">
                <span>{{ __('admin.theme_editor.files') }}</span>
                {{ $this->newFileAction }}
            </div>
            @forelse ($this->tree() as $directory => $paths)
                @if ($directory !== '')
                    <div class="admin-code-dir">
                        {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedFolderOpen) }}
                        {{ $directory }}
                    </div>
                @endif
                @foreach ($paths as $path)
                    <button type="button" wire:click="openFile(@js($path))"
                        @class(['admin-code-file', 'is-nested' => $directory !== '', 'is-active' => $path === $this->file])>
                        {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedDocument) }}
                        <span>{{ $directory !== '' ? substr($path, strlen($directory) + 1) : $path }}</span>
                    </button>
                @endforeach
            @empty
                <p class="admin-muted-text">{{ __('admin.theme_editor.empty') }}</p>
            @endforelse
            <div class="admin-code-files-foot">{{ $this->copyFromParentAction }}</div>
        </aside>

        <section class="admin-code-main">
            @if ($this->file !== null)
                <div class="admin-code-bar">
                    <code>{{ $this->file }}</code>
                    <span>{{ trans_choice('admin.theme_editor.lines', substr_count($content, "\n") + 1, ['count' => substr_count($content, "\n") + 1]) }}</span>
                </div>
                <textarea wire:model="content" spellcheck="false" class="admin-code-area" aria-label="{{ $this->file }}"></textarea>
            @else
                <p class="admin-code-empty">{{ __('admin.theme_editor.empty') }}</p>
            @endif
        </section>

        <div class="admin-code-side">
            <x-filament::section :heading="__('admin.theme_editor.backups_title')" :description="__('admin.theme_editor.backups_help')">
                @forelse ($this->backups() as $stamp => $date)
                    <div class="admin-code-backup">
                        {{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedClock) }}
                        <span>{{ $date }}</span>
                        <button type="button" class="admin-link" wire:click="restoreBackup(@js((string) $stamp))"
                            wire:confirm="{{ __('admin.theme_editor.restore_help') }}">{{ __('admin.theme_editor.restore') }}</button>
                    </div>
                @empty
                    <p class="admin-muted-text">{{ __('admin.theme_editor.no_backups') }}</p>
                @endforelse
            </x-filament::section>

            <x-filament::section :heading="__('admin.theme_editor.check_title')" :description="__('admin.theme_editor.check_help')">
                @if ($this->checked)
                    <ul class="admin-code-check">
                        @foreach ($this->checkResults() as $result)
                            <li class="is-{{ $result['level'] }}">
                                {{ \Filament\Support\generate_icon_html($result['level'] === 'ok' ? \Filament\Support\Icons\Heroicon::OutlinedCheck : \Filament\Support\Icons\Heroicon::OutlinedExclamationTriangle) }}
                                <span>{{ $result['message'] }}</span>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="admin-muted-text">{{ __('admin.theme_editor.check_pending') }}</p>
                @endif
            </x-filament::section>
        </div>
    </div>

</x-filament-panels::page>

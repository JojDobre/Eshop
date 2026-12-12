{{-- Správa z formulára v paneli na čítanie: odosielateľ, čas, formulár a vyplnené polia. --}}
@php
    /** @var \Modules\Forms\Models\FormSubmission|null $submission */
    $submission = $getLivewire()->panelRecord();
@endphp
@if ($submission)
    @php
        $name = $submission->senderName() ?? $submission->email ?? __('forms::admin.anonymous');
        $initials = collect(preg_split('/\s+/', trim($name)))->filter()->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');
        $created = $submission->created_at;
    @endphp
    <div class="admin-mail-pane">
        <header class="admin-mail-pane-head">
            <span class="admin-mail-pane-avatar" aria-hidden="true">{{ $initials }}</span>
            <div>
                <strong>{{ $name }}</strong>
                <span>
                    {{ $submission->email }}@if ($submission->email && $created) · @endif
                    @if ($created){{ \App\Filament\Tables\AdminColumns::relativeDay($created) }}{{ $created->isToday() || $created->isYesterday() ? ' '.$created->format('H:i') : '' }}@endif
                </span>
            </div>
            @if ($submission->form)
                <span class="admin-chip">{{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedDocumentText) }} {{ $submission->form->name }}</span>
            @endif
        </header>
        <dl class="admin-mail-pane-fields">
            @foreach ($submission->fields() as $field)
                <div>
                    <dt>{{ $field['label'] }}</dt>
                    <dd>
                        @if ($field['value'] === '')
                            —
                        @elseif ($field['type'] === 'email')
                            <a href="mailto:{{ $field['value'] }}">{{ $field['value'] }}</a>
                        @elseif ($field['type'] === 'tel')
                            <a href="tel:{{ preg_replace('/[^\d+]/', '', $field['value']) }}">{{ $field['value'] }}</a>
                        @else
                            <span class="admin-mail-pane-text">{{ $field['value'] }}</span>
                        @endif
                    </dd>
                </div>
            @endforeach
        </dl>
    </div>
@endif

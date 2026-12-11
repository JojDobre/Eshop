{{-- Správa v zozname: bodka neprečítanej, odosielateľ, čas, začiatok textu a názov formulára. --}}
@php
    /** @var \Modules\Forms\Models\FormSubmission $submission */
    $submission = $getRecord();
    $created = $submission->created_at;
@endphp
<div @class(['admin-mail-row', 'is-unread' => $submission->read_at === null])>
    <span class="admin-mail-dot" aria-hidden="true"></span>
    <div class="admin-mail-body">
        <div class="admin-mail-head">
            <strong>{{ $submission->senderName() ?? $submission->email ?? __('forms::admin.anonymous') }}</strong>
            @if ($created)
                <span>{{ \App\Filament\Tables\AdminColumns::relativeDay($created) }}{{ $created->isToday() || $created->isYesterday() ? ' '.$created->format('H:i') : '' }}</span>
            @endif
        </div>
        <div class="admin-mail-text">{{ $submission->preview() }}</div>
        @if ($submission->form)
            <span class="admin-chip">{{ $submission->form->name }}</span>
        @endif
    </div>
</div>

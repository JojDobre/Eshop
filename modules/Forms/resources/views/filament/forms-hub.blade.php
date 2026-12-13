{{-- Telefón (F-M-WebFormulare): odkaz na odoslané formuláre s počtom neprečítaných, pod ním nadpis zoznamu. --}}
@php
    $unread = \Modules\Forms\Models\FormSubmission::query()->unread()->count();
@endphp
<div class="admin-forms-hub admin-mobile-only">
    <a href="{{ \Modules\Forms\Filament\Resources\Submissions\FormSubmissionResource::getUrl('index') }}" class="admin-forms-hub-card">
        <span class="admin-forms-hub-icon">{{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedInbox) }}</span>
        <span class="admin-forms-hub-text">
            <strong>{{ __('forms::admin.submissions_nav') }}</strong>
            <small>{{ $unread > 0 ? trans_choice('forms::admin.summary_unread', $unread, ['count' => $unread]) : __('forms::admin.no_unread') }}</small>
        </span>
        @if ($unread > 0)
            <span class="admin-forms-hub-badge">{{ $unread }}</span>
        @endif
    </a>
    <div class="admin-forms-hub-label">{{ __('forms::admin.forms_label') }}</div>
</div>

{{-- Názov zálohy s dátumom; posledná kontrolovaná záloha má štítok. --}}
@php $record = $getRecord(); @endphp
<div class="admin-backup-name">
    <div>
        <code>{{ $record['name'] }}</code>
        @if ($checked === $record['name'])
            <span @class(['admin-pill', 'admin-pill-dot', 'is-success' => $ok, 'is-danger' => ! $ok])>{{ __($ok ? 'admin.backups.checked' : 'admin.backups.check_failed') }}</span>
        @endif
    </div>
    <p>{{ $record['created_at']->isToday() || $record['created_at']->isYesterday() ? \Illuminate\Support\Str::ucfirst($record['created_at']->calendar()) : $record['created_at']->format('j. n. Y H:i') }}</p>
</div>

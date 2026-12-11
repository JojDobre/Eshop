{{-- Karta prihláseného používateľa na stránke Môj profil. --}}
@php
    $parts = preg_split('/\s+/u', trim((string) $user->name)) ?: [];
    $initials = mb_strtoupper(collect($parts)->filter()->take(2)->map(fn ($part) => mb_substr($part, 0, 1))->implode(''));
@endphp
<div class="admin-profile-card">
    <span class="admin-profile-avatar">{{ $initials ?: '?' }}</span>
    <strong>{{ $user->name }}</strong>
    <span class="admin-muted-text">{{ $user->email }}</span>
    @foreach ($user->roles as $role)
        <span class="admin-pill is-info admin-profile-role">{{ __('admin.roles.'.$role->name) }}</span>
    @endforeach
    <dl class="admin-summary-rows">
        <div><dt>{{ __('admin.profile.last_login') }}</dt><dd>{{ $user->last_login_at ? \App\Filament\Tables\AdminColumns::relativeDay($user->last_login_at).' '.$user->last_login_at->format('H:i') : __('admin.users.never') }}</dd></div>
        <div><dt>{{ __('admin.profile.member_since') }}</dt><dd>{{ $user->created_at?->format('j. n. Y') }}</dd></div>
    </dl>
    <form method="post" action="{{ filament()->getLogoutUrl() }}">
        @csrf
        <x-filament::button type="submit" color="gray" :icon="\Filament\Support\Icons\Heroicon::OutlinedArrowRightStartOnRectangle" class="w-full">{{ __('filament-panels::layout.actions.logout.label') }}</x-filament::button>
    </form>
</div>

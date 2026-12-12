{{-- Upozornenia v bočnom paneli (návrh F-*): žltý riadok s textom a odkazom na opravu. --}}
@foreach ($warnings as $warning)
    <div class="admin-panel-warning">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 2 20h20z"/><path d="M12 10v4M12 17h.01"/></svg>
        <span>{{ $warning['text'] }}</span>
        @if (filled($warning['url'] ?? null) && filled($warning['fix'] ?? null))
            <a href="{{ $warning['url'] }}" wire:navigate>{{ $warning['fix'] }}</a>
        @endif
    </div>
@endforeach

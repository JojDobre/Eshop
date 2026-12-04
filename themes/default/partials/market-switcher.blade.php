{{-- Prepínač trhu: krajina, jazyk a mena. Každý trh má vlastnú adresu. --}}
@php($currentMarket = app(\App\Core\Markets\MarketContext::class)->current())
<div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false">
    <button type="button" class="flex items-center gap-1 rounded-md px-2 py-2 text-sm font-medium text-zinc-700 hover:bg-zinc-100"
            @click="open = ! open" :aria-expanded="open.toString()" aria-haspopup="true" aria-label="{{ __('theme::shop.market') }}">
        {{ $currentMarket?->shortLabel() }} · {{ $currentMarket?->currency }}
        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" /></svg>
    </button>
    <ul x-show="open" x-cloak class="absolute right-0 z-50 mt-1 min-w-48 rounded-xl border border-zinc-200 bg-white py-1 text-sm shadow-lg">
        @foreach ($marketLinks as $marketLink)
            @php($isCurrentMarket = $marketLink['market']->id === $currentMarket?->id)
            <li>
                <a href="{{ $marketLink['url'] }}" hreflang="{{ $marketLink['market']->hreflang() }}" lang="{{ $marketLink['market']->locale }}"
                   @class(['flex items-center justify-between gap-4 px-4 py-2 hover:bg-zinc-50', 'font-semibold' => $isCurrentMarket])
                   @if ($isCurrentMarket) aria-current="true" @endif>
                    <span>{{ $marketLink['market']->name }}</span>
                    <span class="text-zinc-500">{{ $marketLink['market']->currency }}</span>
                </a>
            </li>
        @endforeach
    </ul>
</div>

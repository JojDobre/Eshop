{{-- Detail uloženej sekcie v bočnom paneli: upozornenie, bloky a kde je vložená. --}}
@php
    /** @var \App\Models\SavedBlock $record */
    $count = count($usages);
@endphp
<div class="admin-saved-details">
    @include('filament.notice', ['text' => trans_choice('admin.saved_blocks.used_in', $count, ['count' => $count])])

    <section>
        <h3 class="admin-detail-title">{{ __('admin.saved_blocks.blocks_title') }}</h3>
        <div class="admin-block-rows">
            @forelse ($types as $block)
                <div class="admin-block-row">
                    <span class="admin-thumb">{{ \Filament\Support\generate_icon_html($block['icon']) }}</span>
                    <div>
                        <p class="admin-block-row-title">{{ $block['label'] }}</p>
                        @if (filled($block['summary']))
                            <p class="admin-block-row-sub">{{ $block['summary'] }}</p>
                        @endif
                    </div>
                </div>
            @empty
                <p class="admin-muted-text">{{ __('admin.saved_blocks.no_blocks') }}</p>
            @endforelse
        </div>
    </section>

    <section>
        <h3 class="admin-detail-title">{{ __('admin.saved_blocks.where') }}</h3>
        @if ($usages === [])
            <p class="admin-muted-text">{{ __('admin.saved_blocks.nowhere') }}</p>
        @else
            <ul class="admin-usage-list">
                @foreach ($usages as $usage)
                    <li>{{ \Filament\Support\generate_icon_html($usage['icon']) }} {{ $usage['label'] }}</li>
                @endforeach
            </ul>
        @endif
    </section>
</div>

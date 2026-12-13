{{-- Priebeh a poznámky (F-Objednavka): pole na internú poznámku a časová os, najnovšie hore. --}}
@php
    use Modules\Orders\Models\OrderHistoryEntry;
    use Modules\Orders\OrderStatus;
    use Modules\Orders\PaymentStatus;
    use App\Filament\Tables\AdminColumns;
    use Filament\Support\Icons\Heroicon;

    $t = fn (string $key, array $replace = []) => __('orders::admin.timeline.'.$key, $replace);
    $entries = $getRecord()->history()->with('user')->latest('id')->get();
@endphp
<div class="admin-order-timeline">
    <form class="admin-order-note-form" wire:submit="addInternalNote">
        <input type="text" wire:model="internalNote" maxlength="2000" class="admin-order-note-input" placeholder="{{ $t('placeholder') }}" aria-label="{{ $t('placeholder') }}">
        <button type="submit" class="admin-order-note-add" wire:loading.attr="disabled" wire:target="addInternalNote">{{ $t('add') }}</button>
    </form>
    @error('internalNote')
        <p class="admin-order-note-error">{{ $message }}</p>
    @enderror

    <ol class="admin-order-events">
        @foreach ($entries as $entry)
            @php
                $data = $entry->data ?? [];
                $who = $entry->user?->name ?? __('orders::admin.history.system');
                [$icon, $tone, $title, $subtitle] = match ($entry->type) {
                    OrderHistoryEntry::NOTE => [Heroicon::OutlinedPencil, 'primary', null, null],
                    OrderHistoryEntry::STATUS => [Heroicon::OutlinedArrowPath, 'warning',
                        $t('status', ['status' => OrderStatus::tryFrom((string) ($data['to'] ?? ''))?->getLabel() ?? '—']), $who],
                    OrderHistoryEntry::PAYMENT => ($data['to'] ?? null) === PaymentStatus::Paid->value
                        ? [Heroicon::Check, 'success', $t('paid'), $who]
                        : [Heroicon::OutlinedBanknotes, 'gray', $entry->description(), $who],
                    OrderHistoryEntry::CREATED => [Heroicon::OutlinedShoppingCart, 'gray', $t('created'), $t('from_shop')],
                    default => [Heroicon::OutlinedEnvelope, 'gray', $entry->description(), $who],
                };
            @endphp
            <li class="admin-order-event">
                <span class="admin-order-event-icon is-{{ $tone }}">{{ \Filament\Support\generate_icon_html($icon) }}</span>
                <div class="admin-order-event-body">
                    <div class="admin-order-event-head">
                        @if ($entry->type === OrderHistoryEntry::NOTE)
                            <p class="admin-order-event-title"><strong>{{ $who }}</strong> <span>{{ $t('note') }}</span></p>
                        @else
                            <p class="admin-order-event-title"><strong>{{ $title }}</strong></p>
                        @endif
                        <time class="admin-order-event-time" datetime="{{ $entry->created_at->toIso8601String() }}">{{ AdminColumns::relativeDay($entry->created_at).' '.$entry->created_at->format('H:i') }}</time>
                    </div>
                    @if ($entry->type === OrderHistoryEntry::NOTE)
                        <p class="admin-order-event-note">{{ $entry->description() }}</p>
                    @elseif ($subtitle)
                        <p class="admin-order-event-sub">{{ $subtitle }}</p>
                    @endif
                </div>
            </li>
        @endforeach
    </ol>
</div>

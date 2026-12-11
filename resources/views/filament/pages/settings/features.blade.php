<x-filament-panels::page>
    <x-filament::section :heading="__('admin.features.size.label')" :description="__('admin.features.size.cards_help')">
        <div class="admin-size-cards">
            @foreach ($this->sizeCards() as $card)
                <button type="button" @class(['admin-size-card', 'is-active' => $card['active']])
                    @if ($card['selectable'] && ! $card['active']) wire:click="mountAction('changeSize', { size: '{{ $card['key'] }}' })" @else disabled @endif>
                    <span class="admin-size-card-radio"></span>
                    <strong>{{ $card['label'] }}</strong>
                    <span>{{ $card['description'] }}</span>
                </button>
            @endforeach
        </div>
    </x-filament::section>

    <form wire:submit="save">
        {{ $this->form }}

        <div class="admin-form-actions" style="margin-top: 1.5rem;">
            <x-filament::button type="submit">{{ __('admin.features.save') }}</x-filament::button>
        </div>
    </form>

    <x-filament-actions::modals />
</x-filament-panels::page>

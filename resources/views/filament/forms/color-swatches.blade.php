{{-- Vzorky farieb; vlastná farba cez natívny výber farby skrytý za tlačidlom „+“. --}}
@php
    $swatches = $getSwatches();
@endphp
<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div
        class="admin-swatches"
        x-data="{
            state: $wire.$entangle(@js($getStatePath())),
            swatches: @js(array_map('strtolower', $swatches)),
            get current() { return (this.state || '').toLowerCase() },
            get isCustom() { return this.current !== '' && ! this.swatches.includes(this.current) },
        }"
        role="radiogroup"
        @if ($isDisabled()) aria-disabled="true" @endif
    >
        @foreach ($swatches as $swatch)
            <button
                type="button"
                class="admin-swatch"
                style="--swatch: {{ $swatch }}"
                role="radio"
                x-bind:aria-checked="current === @js(strtolower($swatch))"
                x-bind:class="{ 'is-active': current === @js(strtolower($swatch)) }"
                x-on:click="state = @js($swatch)"
                aria-label="{{ $swatch }}"
                @disabled($isDisabled())
            ></button>
        @endforeach

        @if ($isCustomAllowed())
            <label
                class="admin-swatch admin-swatch-custom"
                x-bind:class="{ 'is-active': isCustom }"
                x-bind:style="isCustom ? { '--swatch': state } : {}"
                title="{{ __('admin.forms.custom_color') }}"
            >
                <span x-show="! isCustom">{{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::Plus) }}</span>
                <input type="color" class="fi-sr-only" x-bind:value="state || '#000000'" x-on:input="state = $event.target.value" @disabled($isDisabled())>
            </label>
            @unless ($isCodeHidden())
                <span class="admin-swatch-code" x-text="state"></span>
            @endunless
        @endif
    </div>
</x-dynamic-component>

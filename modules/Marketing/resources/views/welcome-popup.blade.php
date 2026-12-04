{{-- Uvítacie okno s kódom na prvý nákup: každému návštevníkovi iba raz (zapamätá si to prehliadač). --}}
@php($welcomePopup = app(\Modules\Marketing\WelcomePopup::class)->forVisitor())
@if ($welcomePopup)
    <div x-data="{
            open: false,
            copied: false,
            key: 'welcome-popup:{{ md5($welcomePopup['code']) }}',
            init() {
                let seen = false;
                try { seen = localStorage.getItem(this.key) === '1' } catch (e) {}
                if (! seen) setTimeout(() => { this.open = true; this.$nextTick(() => this.$refs.copy?.focus()) }, {{ max(0, $welcomePopup['delay']) * 1000 }});
            },
            close() {
                this.open = false;
                try { localStorage.setItem(this.key, '1') } catch (e) {}
            },
            copy() {
                navigator.clipboard?.writeText(@js($welcomePopup['code'])).then(() => { this.copied = true; setTimeout(() => this.copied = false, 2000) });
            },
         }"
         x-show="open" x-cloak @keydown.escape.window="open && close()"
         class="welcome-popup fixed inset-0 z-[70] flex items-end justify-center bg-zinc-900/50 p-4 sm:items-center"
         role="dialog" aria-modal="true" aria-labelledby="welcome-popup-title" data-welcome-popup>
        <div class="relative w-full max-w-md rounded-2xl bg-white p-6 text-center shadow-2xl sm:p-8" @click.outside="close()"
             x-show="open" x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="translate-y-4 opacity-0" x-transition:enter-end="translate-y-0 opacity-100">
            <button type="button" class="absolute right-3 top-3 rounded-full p-2 text-zinc-400 hover:bg-zinc-100 hover:text-zinc-700" @click="close()" aria-label="{{ __('marketing::shop.welcome.close') }}">
                <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" d="M6 6l12 12M18 6 6 18" /></svg>
            </button>
            <h2 id="welcome-popup-title" class="text-2xl font-semibold tracking-tight">{{ $welcomePopup['title'] }}</h2>
            <p class="mt-2 text-zinc-600">{{ $welcomePopup['text'] }}</p>
            <p class="mt-6 text-xs font-medium uppercase tracking-wide text-zinc-500">{{ __('marketing::shop.welcome.code') }}</p>
            <p class="mt-1 rounded-xl border-2 border-dashed border-primary px-4 py-3 font-mono text-2xl font-bold tracking-widest text-primary">{{ $welcomePopup['code'] }}</p>
            <p class="mt-2 text-sm text-zinc-500">{{ __('marketing::shop.welcome.hint') }}</p>
            <div class="mt-6 flex flex-col gap-2 sm:flex-row">
                <button type="button" x-ref="copy" class="btn btn-primary flex-1" @click="copy()">
                    <span x-text="copied ? @js(__('marketing::shop.welcome.copied')) : @js(__('marketing::shop.welcome.copy'))">{{ __('marketing::shop.welcome.copy') }}</span>
                </button>
                <button type="button" class="btn btn-secondary flex-1" @click="close()">{{ __('marketing::shop.welcome.shop') }}</button>
            </div>
        </div>
    </div>
@endif

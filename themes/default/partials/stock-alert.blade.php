{{-- Strážny pes: e-mail, keď bude vypredaný tovar (alebo vybraný variant) znova skladom. --}}
<form method="POST" action="{{ route('stock-alerts.store') }}" class="stock-alert mt-8 rounded-2xl border border-zinc-200 p-5">
    @csrf
    <input type="hidden" name="product_id" value="{{ $product->id }}">
    <div class="hidden" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>
    <p class="font-semibold">{{ __('catalog::shop.stock_alert.title') }}</p>
    <p class="mt-1 text-sm text-zinc-600">{{ __('catalog::shop.stock_alert.text') }}</p>
    @if ($soldOutVariants->isNotEmpty())
        <label for="stock-alert-variant" class="label mt-4">{{ __('catalog::shop.stock_alert.variant') }}</label>
        <select id="stock-alert-variant" name="variant_id" class="input mt-1.5">
            @unless ($available)
                <option value="">{{ __('catalog::shop.stock_alert.any_variant') }}</option>
            @endunless
            @foreach ($soldOutVariants as $soldOutVariant)
                <option value="{{ $soldOutVariant->id }}">{{ $soldOutVariant->name() }}</option>
            @endforeach
        </select>
    @endif
    <div class="mt-4 flex flex-col gap-2 sm:flex-row">
        <label for="stock-alert-email" class="sr-only">{{ __('catalog::shop.stock_alert.email') }}</label>
        <input id="stock-alert-email" type="email" name="email" required autocomplete="email" value="{{ old('email', auth('customer')->user()?->email) }}"
               placeholder="{{ __('catalog::shop.stock_alert.email') }}" class="input flex-1">
        <button type="submit" class="btn btn-primary">{{ __('catalog::shop.stock_alert.submit') }}</button>
    </div>
    @error('email') <p class="field-error">{{ $message }}</p> @enderror
    <p class="mt-2 text-xs text-zinc-500">{{ __('catalog::shop.stock_alert.privacy') }}</p>
</form>

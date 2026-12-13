{{-- Fotky od zákazníka pod popisom (F-Vratenie): náhľady, kliknutím sa otvorí fotka v plnej veľkosti. --}}
@php
    /** @var \Modules\Returns\Models\ReturnRequest $request */
    $request = $getRecord();
@endphp
<div class="admin-return-photos">
    @foreach ((array) $request->photos as $index => $path)
        <a href="{{ $request->photoUrl($index) }}" target="_blank" rel="noopener" class="admin-return-photo" aria-label="{{ __('returns::admin.photo', ['number' => $index + 1]) }}">
            <img src="{{ $request->photoUrl($index) }}" alt="" loading="lazy">
        </a>
    @endforeach
</div>

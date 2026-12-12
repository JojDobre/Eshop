{{-- Hromadné akcie ako tlačidlá vpravo v lište výberu („1 vybraný · Zmeniť cenu · Kategória · Skryť · Odstrániť“). --}}
<div class="admin-bulk-bar">
    @foreach ($actions as $action)
        {{ $action }}
    @endforeach
</div>

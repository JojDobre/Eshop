{{-- Názov modulu, technický názov, popis a prípadný problém. --}}
@php $record = $getRecord(); @endphp
<div class="admin-module-title">
    <div><strong>{{ $record['title'] }}</strong> <code class="admin-code">{{ $record['key'] }}</code></div>
    <p>{{ $record['description'] }}</p>
    @if ($record['problem'])
        <p class="admin-text-danger">{{ $record['problem'] }}</p>
    @endif
</div>

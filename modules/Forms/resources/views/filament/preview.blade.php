{{-- Približný náhľad formulára v administrácii – polia podľa šírky, povinné s hviezdičkou. --}}
<div class="admin-form-preview">
    @forelse ($fields as $field)
        <div @class(['admin-form-preview-field', 'is-half' => $field['width'] === 'half'])>
            @if ($field['type'] === 'checkbox')
                <label class="admin-form-preview-check"><span></span>{{ $field['label'] }}@if ($field['required'])<em>*</em>@endif</label>
            @else
                <label>{{ $field['label'] }}@if ($field['required'])<em>*</em>@endif</label>
                <span @class(['admin-form-preview-input', 'is-area' => $field['type'] === 'textarea'])>{{ $field['type'] === 'select' ? ($field['options'][0] ?? '') : $field['placeholder'] }}</span>
            @endif
        </div>
    @empty
        <p class="admin-muted-text">{{ __('forms::admin.preview_empty') }}</p>
    @endforelse
    <span class="admin-form-preview-submit">{{ $submit }}</span>
</div>

{{-- Riešenie priamo v karte (F-Vratenie): výber výsledku a odpoveď; potvrdí sa tlačidlom v hlavičke. --}}
<div class="admin-return-decision">
    <div class="admin-return-decision-options" role="radiogroup">
        @foreach ($this->decisionOptions() as $value => $label)
            <label class="admin-return-decision-option">
                <input type="radio" wire:model.live="decision.outcome" value="{{ $value }}" class="fi-radio-input">
                <span>{{ $label }}</span>
            </label>
        @endforeach
    </div>
    <label class="admin-return-decision-reply">
        <span>{{ __('returns::admin.actions.reply') }}</span>
        <textarea wire:model.blur="decision.resolution" rows="3" maxlength="2000" class="fi-input" placeholder="{{ __('returns::admin.reply_placeholder') }}"></textarea>
    </label>
</div>

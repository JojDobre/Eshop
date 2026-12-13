{{-- Náhľad kupónu ako lístok: kód (alebo vzor) a zhrnutie zľavy s podmienkami (F-Kupony). --}}
<div class="admin-coupon-preview">
    <span class="admin-coupon-preview-icon">{{ \Filament\Support\generate_icon_html(\Filament\Support\Icons\Heroicon::OutlinedTicket) }}</span>
    <div>
        <strong @class(['is-placeholder' => blank($code)])>{{ $code ?: __('orders::admin.coupons.code_sample') }}</strong>
        <span>{{ $summary ?: __('orders::admin.coupons.preview_empty') }}</span>
    </div>
</div>

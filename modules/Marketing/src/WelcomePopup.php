<?php

namespace Modules\Marketing;

use Modules\Orders\Models\Coupon;
use Modules\Orders\Models\Order;

/**
 * Uvítacie okno s kódom na prvý nákup (zobrazí sa každému návštevníkovi iba raz).
 */
class WelcomePopup
{
    /**
     * Obsah okna pre aktuálneho návštevníka, null = okno sa nezobrazí.
     *
     * @return array{title: string, text: string, code: string, delay: int}|null
     */
    public function forVisitor(): ?array
    {
        if (! MarketingSettings::get('welcome_enabled') || ! class_exists(Coupon::class)) {
            return null;
        }

        $coupon = Coupon::findByCode((string) MarketingSettings::get('welcome_coupon', ''));

        if ($coupon === null || ! $coupon->is_active || ($coupon->ends_at !== null && $coupon->ends_at->isPast())
            || ($coupon->usage_limit !== null && $coupon->used_count >= $coupon->usage_limit)) {
            return null;
        }

        // Prihlásený zákazník, ktorý už nakúpil, okno s kódom na prvý nákup neuvidí.
        $customer = auth('customer')->user();

        if ($customer !== null && Order::query()->where('email', $customer->email)->exists()) {
            return null;
        }

        $locale = app()->getLocale();
        $texts = (array) (MarketingSettings::get('welcome_texts', [])[$locale] ?? []);

        return [
            'title' => filled($texts['title'] ?? null) ? (string) $texts['title'] : __('marketing::shop.welcome.title'),
            'text' => filled($texts['text'] ?? null) ? (string) $texts['text'] : __('marketing::shop.welcome.text'),
            'code' => $coupon->code,
            'delay' => (int) MarketingSettings::get('welcome_delay', 3),
        ];
    }
}

<?php

namespace Modules\Catalog;

use App\Core\Content\LocalizedUrls;
use App\Core\Markets\MarketContext;
use App\Core\Markets\Markets;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Modules\Catalog\Mail\StockAvailableMail;
use Modules\Catalog\Models\Product;
use Modules\Catalog\Models\ProductVariant;
use Modules\Catalog\Models\StockAlert;
use Throwable;

/**
 * Strážny pes: prihlásenie na upozornenie a odoslanie e-mailov, keď je tovar znova skladom.
 */
class StockAlerts
{
    /** Prihlási e-mail na upozornenie (opakované prihlásenie nevytvorí ďalší záznam). */
    public function subscribe(Product $product, ?ProductVariant $variant, string $email, string $locale): StockAlert
    {
        $email = Str::lower(trim($email));

        return StockAlert::query()->pending()->firstOrCreate(
            ['product_id' => $product->id, 'product_variant_id' => $variant?->id, 'email' => $email],
            ['locale' => $locale, 'market_id' => app(MarketContext::class)->current()?->id, 'token' => Str::random(48)],
        );
    }

    public function unsubscribe(string $token): bool
    {
        return StockAlert::query()->pending()->where('token', $token)->delete() > 0;
    }

    /**
     * Pošle upozornenia k produktu, ak sa dá znova kúpiť (variant: keď je skladom daný variant).
     *
     * @return int Počet odoslaných upozornení.
     */
    public function notifyIfAvailable(Product $product): int
    {
        $alerts = StockAlert::query()->pending()->where('product_id', $product->id)->get();

        if ($alerts->isEmpty() || ! $product->is_visible) {
            return 0;
        }

        $product->load('variants');
        $sent = 0;

        foreach ($alerts as $alert) {
            $variant = $alert->product_variant_id !== null ? $product->variants->firstWhere('id', $alert->product_variant_id) : null;

            if (! $this->isAvailable($product, $variant, $alert->product_variant_id !== null)) {
                continue;
            }

            try {
                $url = $this->productUrl($product, $alert);
                Mail::to($alert->email)->locale($alert->locale)->send(new StockAvailableMail($product, $variant, $url, $this->unsubscribeUrl($alert), $alert->locale));
                $alert->update(['notified_at' => now()]);
                $sent++;
            } catch (Throwable $e) {
                Log::error('Stock alert e-mail failed.', ['alert' => $alert->id, 'exception' => $e]);
            }
        }

        return $sent;
    }

    private function isAvailable(Product $product, ?ProductVariant $variant, bool $forVariant): bool
    {
        if ($forVariant) {
            return $variant !== null && $variant->is_active && $variant->setRelation('product', $product)->isAvailable();
        }

        if ($product->hasVariants()) {
            return $product->variants->contains(fn (ProductVariant $item) => $item->is_active && $item->setRelation('product', $product)->isAvailable());
        }

        return $product->isAvailable();
    }

    private function productUrl(Product $product, StockAlert $alert): string
    {
        $market = app(Markets::class)->find($alert->market_id);
        $urls = app(LocalizedUrls::class);

        return $market !== null
            ? $urls->inMarket($market, fn () => $product->url(), $alert->locale)
            : $urls->in($alert->locale, fn () => $product->url());
    }

    private function unsubscribeUrl(StockAlert $alert): string
    {
        return route('stock-alerts.unsubscribe', $alert->token);
    }
}

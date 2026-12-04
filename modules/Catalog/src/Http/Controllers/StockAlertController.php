<?php

namespace Modules\Catalog\Http\Controllers;

use App\Core\Content\ContentLocale;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Catalog\Models\Product;
use Modules\Catalog\StockAlerts;

/**
 * Strážny pes v obchode: prihlásenie na upozornenie a jeho zrušenie z odkazu v e-maile.
 */
class StockAlertController extends Controller
{
    public function store(Request $request, StockAlerts $alerts): RedirectResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer'],
            'variant_id' => ['nullable', 'integer'],
            'email' => ['required', 'email:rfc', 'max:255'],
            // Pole pre roboty – človek ho nevidí ani nevyplní.
            'website' => ['nullable', 'max:0'],
        ]);

        $product = Product::query()->visible()->with('variants')->findOrFail($data['product_id']);
        $variant = filled($data['variant_id'] ?? null) ? $product->variants->firstWhere('id', (int) $data['variant_id']) : null;

        $alerts->subscribe($product, $variant, $data['email'], app(ContentLocale::class)->current());

        return back()->with('success', __('catalog::shop.stock_alert.saved'));
    }

    public function unsubscribe(string $token, StockAlerts $alerts): View
    {
        $alerts->unsubscribe($token);

        return view('catalog::message', [
            'title' => __('catalog::shop.stock_alert.unsubscribed_title'),
            'message' => __('catalog::shop.stock_alert.unsubscribed'),
        ]);
    }
}

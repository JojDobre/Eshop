<?php

namespace Tests\Feature\Shop;

use Illuminate\Support\Facades\Mail;
use Modules\Catalog\Mail\StockAvailableMail;
use Modules\Catalog\Models\StockAlert;

class StockAlertTest extends ShopTestCase
{
    public function test_customer_subscribes_and_gets_email_when_back_in_stock(): void
    {
        Mail::fake();
        $product = $this->product('Prepeličie vajcia', stock: 0, attributes: ['track_stock' => true]);
        $url = '/produkt/'.$product->getTranslation('slug', 'sk');

        $this->get($url)->assertOk()->assertSee('Strážny pes')->assertSee(route('stock-alerts.store'), false);

        $this->from($url)->post(route('stock-alerts.store'), ['product_id' => $product->id, 'email' => 'Jana@Example.com'])
            ->assertRedirect($url)->assertSessionHas('success');
        // Opakované prihlásenie nevytvorí druhý záznam.
        $this->post(route('stock-alerts.store'), ['product_id' => $product->id, 'email' => 'jana@example.com']);
        $this->assertSame(1, StockAlert::query()->count());

        $product->update(['stock_quantity' => 5]);

        Mail::assertSent(StockAvailableMail::class, fn (StockAvailableMail $mail) => $mail->hasTo('jana@example.com') && str_contains($mail->productUrl, $product->getTranslation('slug', 'sk')));
        $this->assertNotNull(StockAlert::query()->sole()->notified_at);

        // Ďalšie naskladnenie už e-mail nepošle.
        $product->update(['stock_quantity' => 0]);
        $product->update(['stock_quantity' => 3]);
        Mail::assertSentCount(1);
    }

    public function test_no_form_for_available_product_and_bots_are_ignored(): void
    {
        $product = $this->product('Skladom', stock: 5, attributes: ['track_stock' => true]);
        $this->get('/produkt/'.$product->getTranslation('slug', 'sk'))->assertOk()->assertDontSee(route('stock-alerts.store'), false);

        $this->post(route('stock-alerts.store'), ['product_id' => $product->id, 'email' => 'bot@example.com', 'website' => 'http://spam'])
            ->assertSessionHasErrors('website');
        $this->assertSame(0, StockAlert::query()->count());
    }

    public function test_alert_can_be_cancelled_from_email_link(): void
    {
        $product = $this->product('Vypredané', stock: 0, attributes: ['track_stock' => true]);
        $this->post(route('stock-alerts.store'), ['product_id' => $product->id, 'email' => 'jana@example.com']);
        $alert = StockAlert::query()->sole();

        $this->get(route('stock-alerts.unsubscribe', $alert->token))->assertOk()->assertSee('Upozornenie zrušené');
        $this->assertSame(0, StockAlert::query()->count());
    }

    public function test_mail_renders_with_links(): void
    {
        $product = $this->product('Prepeličie vajcia');
        $mail = new StockAvailableMail($product, null, 'https://shop.test/produkt/x', 'https://shop.test/zrusit', 'sk');

        $mail->assertSeeInHtml('Prepeličie vajcia');
        $mail->assertSeeInHtml('https://shop.test/produkt/x');
        $mail->assertSeeInHtml('https://shop.test/zrusit');
        $mail->assertHasSubject('Prepeličie vajcia je znova skladom');
    }
}

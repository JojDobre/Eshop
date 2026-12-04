<?php

namespace Modules\Catalog\Mail;

use App\Core\Mail\EmailTemplates;
use App\Settings\GeneralSettings;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Modules\Catalog\Models\Product;
use Modules\Catalog\Models\ProductVariant;

/**
 * Strážny pes: tovar je znova skladom.
 */
class StockAvailableMail extends Mailable
{
    use Queueable, SerializesModels;

    public const RAW = ['product_url', 'unsubscribe_url'];

    public function __construct(
        public readonly Product $product,
        public readonly ?ProductVariant $variant,
        public readonly string $productUrl,
        public readonly string $unsubscribeUrl,
        public readonly string $customerLocale,
    ) {}

    /**
     * @return array{subject: string, body: string}
     */
    private function rendered(): array
    {
        $name = $this->product->getTranslation('name', $this->customerLocale);

        return app(EmailTemplates::class)->render('catalog.stock_available', [
            'product_name' => $this->variant ? $name.' ('.$this->variant->name().')' : $name,
            'product_url' => $this->productUrl,
            'unsubscribe_url' => $this->unsubscribeUrl,
            'shop_name' => app(GeneralSettings::class)->shop_name,
        ], $this->customerLocale, self::RAW);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->rendered()['subject']);
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.template', with: ['body' => $this->rendered()['body']]);
    }
}

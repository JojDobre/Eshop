<?php

namespace Tests\Feature\Integrations;

use Illuminate\Support\Facades\Log;
use Modules\Shipping\Carriers\CarrierException;
use Modules\Shipping\Carriers\CarrierRegistry;
use Modules\Shipping\Carriers\OwnPointsCarrier;
use Modules\Shipping\Models\PickupPoint;
use Modules\Shipping\Models\ShippingMethod;
use Modules\Shipping\ShippingType;
use Modules\Shipping\SyncPickupPoints;
use Modules\Stripe\StripeClientApi;
use Modules\Stripe\StripeSettings;
use Stripe\ApiRequestor;
use Stripe\HttpClient\ClientInterface;
use Tests\Feature\Shop\ShopTestCase;
use Tests\Support\FakeCarrier;

/**
 * Napojenia na služby tretích strán bez skutočnej siete: požiadavky aj odpovede sú podvrhnuté.
 */
class ExternalApisTest extends ShopTestCase
{
    public function test_pickup_points_are_synced_only_for_used_configured_carriers_and_failures_are_reported(): void
    {
        Log::spy();
        $working = new FakeCarrier('working');
        $working->pickupPoints = 120;
        $broken = new FakeCarrier('broken');
        $broken->pickupPoints = new CarrierException('API nedostupné');
        $unused = new FakeCarrier('unused');
        $unused->pickupPoints = new CarrierException('nemá sa volať');

        foreach ([$working, $broken, $unused] as $carrier) {
            app(CarrierRegistry::class)->register($carrier);
        }

        foreach (['working', 'broken', 'missing'] as $position => $carrier) {
            ShippingMethod::query()->create(['name' => 'Výdajné miesto '.$carrier, 'type' => ShippingType::PickupPoint, 'price' => 299, 'carrier' => $carrier, 'position' => $position]);
        }
        ShippingMethod::query()->create(['name' => 'Kuriér', 'type' => ShippingType::Delivery, 'price' => 399, 'carrier' => 'unused', 'position' => 9]);

        $this->assertSame(['working' => 120, 'broken' => 'API nedostupné'], app(SyncPickupPoints::class)->handle());
        Log::shouldHaveReceived('warning')->once()->withArgs(fn (string $message, array $context): bool => $context['module'] === 'broken');
    }

    public function test_own_pickup_points_count_only_active_points_and_offer_list_selector(): void
    {
        $carrier = app(CarrierRegistry::class)->find(OwnPointsCarrier::KEY);
        $this->assertInstanceOf(OwnPointsCarrier::class, $carrier);

        foreach (['ba' => true, 'ke' => true, 'za' => false] as $code => $active) {
            PickupPoint::query()->create(['carrier' => OwnPointsCarrier::KEY, 'code' => $code, 'name' => 'Predajňa '.$code, 'street' => 'Hlavná 1', 'city' => 'Mesto', 'zip' => '81101', 'country' => 'SK', 'is_active' => $active]);
        }
        PickupPoint::query()->create(['carrier' => 'packeta', 'code' => 'x', 'name' => 'Cudzie', 'street' => 'Hlavná 1', 'city' => 'Mesto', 'zip' => '81101', 'country' => 'SK']);

        $this->assertSame(2, $carrier->syncPickupPoints());
        $this->assertTrue($carrier->supports(ShippingType::PickupPoint));
        $this->assertFalse($carrier->supports(ShippingType::Delivery));
        $this->assertSame(['list' => true], $carrier->pickupSelector(new ShippingMethod));
        $this->assertNull($carrier->trackingUrl('123'));
        $this->assertSame(__('shipping::admin.own_points.carrier'), $carrier->label());
        $this->assertCount(1, $carrier->methodFields());
    }

    public function test_stripe_client_sends_secret_key_and_reads_responses(): void
    {
        app(StripeSettings::class)->fill(['secret_key' => 'sk_test_123'])->save();
        $http = new class implements ClientInterface
        {
            /** @var list<array{method: string, url: string, headers: array<int, string>, params: array<string, mixed>}> */
            public array $requests = [];

            public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null)
            {
                $this->requests[] = ['method' => $method, 'url' => $absUrl, 'headers' => $headers, 'params' => $params];
                $body = match (true) {
                    str_contains($absUrl, '/v1/balance') => ['object' => 'balance', 'livemode' => false, 'available' => []],
                    default => ['id' => 'cs_test_1', 'object' => 'checkout.session', 'url' => 'https://checkout.stripe.com/c/pay/cs_test_1', 'payment_status' => 'paid'],
                };

                return [json_encode($body), 200, []];
            }
        };
        ApiRequestor::setHttpClient($http);

        try {
            $api = new StripeClientApi;
            $session = $api->createCheckoutSession(['mode' => 'payment', 'line_items' => [['price' => 'price_1', 'quantity' => 1]]]);
            $retrieved = $api->retrieveCheckoutSession('cs_test_1');
            $mode = $api->verify();
        } finally {
            ApiRequestor::setHttpClient(null);
        }

        $this->assertSame('cs_test_1', $session['id']);
        $this->assertSame('paid', $retrieved['payment_status']);
        $this->assertSame('test', $mode);
        $this->assertSame(['post', 'get', 'get'], array_column($http->requests, 'method'));
        $this->assertStringEndsWith('/v1/checkout/sessions', $http->requests[0]['url']);
        $this->assertStringEndsWith('/v1/checkout/sessions/cs_test_1', $http->requests[1]['url']);
        $this->assertSame('payment', $http->requests[0]['params']['mode']);
        $this->assertContains('Authorization: Bearer sk_test_123', $http->requests[0]['headers']);
    }
}

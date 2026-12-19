<?php

namespace Tests\Feature\Shop;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Livewire\Livewire;
use Modules\Ppl\PplCarrier;
use Modules\Reservations\Bookings;
use Modules\Reservations\Models\BookingResource;
use Modules\Reservations\Models\BookingService;
use Modules\Shipping\Carriers\OwnPointsCarrier;
use Modules\Shipping\Filament\Resources\OwnPickupPoints\Pages\ManageOwnPickupPoints;
use Modules\Shipping\Models\PickupPoint;
use Modules\Shipping\Models\ShippingMethod;
use Modules\Shipping\ShippingType;
use ReflectionMethod;

/**
 * Preklady textov mimo jazykových súborov: vlastné výdajné miesta, zamestnanci a miestnosti rezervácií,
 * chybové hlásenia formulárov a otváracie hodiny z kuriérov.
 */
class ShopTranslationsTest extends ShopTestCase
{
    public function test_own_pickup_point_is_shown_in_customer_language(): void
    {
        $this->useShopLocales(['en']);
        $point = PickupPoint::query()->create(['carrier' => OwnPointsCarrier::KEY, 'code' => 'ba', 'name' => 'Predajňa Bratislava', 'street' => 'Hlavná 1',
            'city' => 'Bratislava', 'zip' => '81101', 'country' => 'SK', 'opening_hours' => 'Po–Pi 9–17']);
        $point->setTranslation('name', 'en', 'Bratislava store')->setTranslation('opening_hours', 'en', 'Mon–Fri 9–17')->save();
        $method = ShippingMethod::query()->create(['name' => 'Predajňa', 'type' => ShippingType::PickupPoint, 'price' => 0, 'carrier' => OwnPointsCarrier::KEY]);

        $this->getJson('/en/checkout/pickup-points?method='.$method->id.'&q=Bratislava')->assertOk()
            ->assertJsonPath('points.0.name', 'Bratislava store')
            ->assertJsonPath('points.0.opening_hours', 'Mon–Fri 9–17');
        $this->getJson('/pokladna/vydajne-miesta?method='.$method->id.'&q=Bratislava')->assertOk()
            ->assertJsonPath('points.0.name', 'Predajňa Bratislava');

        // Vyhľadáva sa aj naďalej podľa hlavného názvu (stĺpec ostal textový).
        $this->assertSame(1, PickupPoint::query()->search('Predajňa')->count());
        $this->assertSame('Bratislava store', $point->fresh()->localized('name', 'en'));
        $this->assertSame('Predajňa Bratislava', $point->fresh()->localized('name', 'de'));
    }

    public function test_admin_translates_own_pickup_point(): void
    {
        $this->useShopLocales(['en', 'cs']);
        $this->actingAs($this->superAdmin());

        Livewire::test(ManageOwnPickupPoints::class)
            ->fillForm(['name' => 'Predajňa Žilina', 'street' => 'Mariánske nám. 1', 'city' => 'Žilina', 'zip' => '01001', 'country' => 'SK',
                'opening_hours' => 'Po–Pi 9–18', 'is_active' => true, 'translation_name_en' => 'Žilina store', 'translation_opening_hours_en' => 'Mon–Fri 9–18'], 'panelForm')
            ->call('savePanel')
            ->assertHasNoFormErrors([], 'panelForm');

        $point = PickupPoint::query()->sole();
        $this->assertSame('Predajňa Žilina', $point->name);
        $this->assertEquals(['name' => ['en' => 'Žilina store'], 'opening_hours' => ['en' => 'Mon–Fri 9–18']], $point->translations);
        $this->assertSame('', $point->getTranslation('name', 'cs', false));

        // Vymazaný preklad sa odstráni úplne.
        $point->forgetTranslation('name', 'en')->forgetTranslation('opening_hours', 'en')->save();
        $this->assertNull($point->fresh()->translations);
    }

    public function test_booking_resource_name_is_translated_in_customer_emails(): void
    {
        Mail::fake();
        $this->travelTo(Carbon::parse('2027-05-10 08:00'));
        $room = BookingResource::query()->create(['name' => 'Veľká sála', 'type' => 'room', 'schedule' => ['2' => [['09:00', '17:00']]]]);
        $room->setTranslation('name', 'en', 'Main hall')->save();
        $service = BookingService::query()->create(['name' => 'Prenájom', 'duration_minutes' => 60, 'price' => 2000]);
        $service->resources()->attach($room);

        $booking = app(Bookings::class)->bookService($service, Carbon::parse('2027-05-11 10:00'), ['customer_name' => 'Jana', 'email' => 'jana@example.com']);
        $this->assertSame('Veľká sála', Bookings::variables($booking)['booking_resource']);

        $booking->update(['locale' => 'en']);
        $this->assertSame('Main hall', Bookings::variables($booking->fresh(['resource']))['booking_resource']);
    }

    public function test_validation_messages_exist_in_every_shop_language(): void
    {
        foreach (['de' => 'E-Mail', 'pl' => 'e-mail', 'hu' => 'e-mail', 'uk' => 'електронна пошта', 'fr' => 'e-mail'] as $locale => $attribute) {
            app()->setLocale($locale);
            $message = Validator::make(['email' => 'x', 'list' => 'a'], ['email' => 'email', 'list' => 'list'])->errors();

            $this->assertStringContainsString($attribute, (string) $message->first('email'), $locale);
            $this->assertStringNotContainsString('validation.', (string) $message->first('list'), $locale);
            $this->assertStringNotContainsString('The list field', (string) $message->first('list'), $locale);
        }
    }

    public function test_courier_opening_hours_use_shop_language(): void
    {
        $method = new ReflectionMethod(PplCarrier::class, 'openingHours');
        $hours = [['weekDay' => 1, 'openFrom' => '08:00', 'openTo' => '16:00'], ['weekDay' => 2, 'openFrom' => '08:00', 'openTo' => '16:00']];

        $this->assertStringContainsString('Po', (string) $method->invoke(null, $hours));

        $this->useShopLocales(['sk'], default: 'de');
        $this->assertStringContainsString('Mo', (string) $method->invoke(null, $hours));
        $this->assertStringNotContainsString('Po', (string) $method->invoke(null, $hours));
    }
}

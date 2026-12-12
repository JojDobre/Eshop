<?php

namespace Tests\Feature\Storefront;

use App\Filament\Widgets\ShopStatus;
use Illuminate\Support\Facades\DB;
use Modules\Storefront\Visits\VisitCounter;
use Tests\Feature\InstalledTestCase;

class VisitCounterTest extends InstalledTestCase
{
    private const BROWSER = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) Safari/604.1';

    public function test_a_visitor_is_counted_once_per_day(): void
    {
        $this->withHeader('User-Agent', self::BROWSER)->get('/')->assertOk();
        $this->withHeader('User-Agent', self::BROWSER)->get('/')->assertOk();

        $this->assertSame(1, app(VisitCounter::class)->count());
    }

    public function test_bots_and_administration_are_not_counted(): void
    {
        $this->withHeader('User-Agent', 'Googlebot/2.1 (+http://www.google.com/bot.html)')->get('/')->assertOk();
        $this->withHeader('User-Agent', self::BROWSER)->get('/admin/login');

        $this->assertSame(0, app(VisitCounter::class)->count());
        $this->assertSame(0, DB::table('storefront_visits')->count());
    }

    public function test_dashboard_shop_card_shows_visits_and_conversion(): void
    {
        DB::table('storefront_visits')->insert(['day' => now()->toDateString(), 'visits' => 184]);

        $this->actingAs($this->superAdmin());
        $labels = array_column((new ShopStatus)->tiles(), 'value', 'label');

        $this->assertSame('184', $labels[__('admin.dashboard.visits_today')]);
        $this->assertSame('0,0 %', $labels[__('admin.dashboard.conversion')]);
        $this->assertArrayHasKey(__('admin.dashboard.version'), $labels);
    }
}

<?php

namespace Modules\Storefront\Visits;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Jednoduché počítadlo návštev obchodu: jedna relácia sa za deň započíta raz.
 * Neukladá IP adresy ani nič, čo by identifikovalo návštevníka – len súčet za deň.
 */
class VisitCounter
{
    private const SESSION_KEY = 'storefront.visit_day';

    private const TABLE = 'storefront_visits';

    // Roboty, náhľady odkazov a nástroje, ktoré nie sú skutoční návštevníci.
    private const BOTS = '/bot|crawl|spider|slurp|preview|monitor|lighthouse|headless|curl|wget|python|java\/|httpclient|facebookexternalhit|embedly/i';

    public function shouldCount(Request $request, Response $response): bool
    {
        if (! $request->isMethod('GET') || $request->ajax() || $request->prefetch() || ! $request->hasSession()) {
            return false;
        }

        // Administrácia, inštalátor a technické adresy sa nepočítajú.
        if ($request->is('admin', 'admin/*', 'livewire*', 'install*', 'up', 'api/*', 'storage/*', 'build/*')) {
            return false;
        }

        $agent = (string) $request->userAgent();

        if ($agent === '' || preg_match(self::BOTS, $agent) === 1) {
            return false;
        }

        return $response->isSuccessful()
            && str_contains((string) $response->headers->get('Content-Type', 'text/html'), 'text/html');
    }

    public function record(Request $request): void
    {
        $today = now()->toDateString();
        $session = $request->session();

        if ($session->get(self::SESSION_KEY) === $today) {
            return;
        }

        $session->put(self::SESSION_KEY, $today);

        DB::table(self::TABLE)->upsert(
            [['day' => $today, 'visits' => 1]],
            ['day'],
            ['visits' => DB::raw('visits + 1')],
        );
    }

    /** Počet návštev za daný deň (predvolene dnes). */
    public function count(?Carbon $day = null): int
    {
        return (int) DB::table(self::TABLE)->where('day', ($day ?? now())->toDateString())->value('visits');
    }
}

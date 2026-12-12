<?php

namespace Modules\Storefront\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Modules\Storefront\Visits\VisitCounter;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Započíta návštevu obchodu (pre kartu „Obchod“ na nástenke). Chyba počítadla nikdy nezastaví stránku.
 */
class CountVisit
{
    public function __construct(private VisitCounter $counter) {}

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        try {
            if ($this->counter->shouldCount($request, $response)) {
                $this->counter->record($request);
            }
        } catch (Throwable $e) {
            report($e);
        }

        return $response;
    }
}

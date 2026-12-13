<?php

namespace Modules\Returns\Actions;

use Modules\Returns\Models\ReturnRequest;
use Modules\Returns\Models\ReturnRequestNote;

/**
 * Pridá internú poznámku do priebehu vybavovania žiadosti (zákazník ju nevidí).
 */
class AddReturnNote
{
    public function handle(ReturnRequest $request, string $body, ?int $userId = null): ?ReturnRequestNote
    {
        $body = trim($body);

        if ($body === '') {
            return null;
        }

        return $request->notes()->create(['body' => mb_substr($body, 0, 5000), 'user_id' => $userId]);
    }
}

<?php

namespace Modules\Returns\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Interná poznámka v priebehu vybavovania žiadosti.
 *
 * @property int $id
 * @property int $return_request_id
 * @property int|null $user_id
 * @property string $body
 * @property Carbon $created_at
 * @property-read User|null $user
 */
class ReturnRequestNote extends Model
{
    protected $guarded = [];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

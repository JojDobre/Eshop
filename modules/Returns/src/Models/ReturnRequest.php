<?php

namespace Modules\Returns\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Modules\Orders\Models\Order;
use Modules\Returns\ComplaintResolution;
use Modules\Returns\ReturnStatus;
use Modules\Returns\ReturnType;

/**
 * @property int $id
 * @property int $order_id
 * @property string $number
 * @property ReturnType $type
 * @property ReturnStatus $status
 * @property list<array{order_item_id: int, name: string, quantity: int}> $items
 * @property string|null $reason
 * @property list<string>|null $photos
 * @property ComplaintResolution|null $preferred_resolution
 * @property string|null $refund_account
 * @property Carbon $deadline_at
 * @property string|null $resolution
 * @property Carbon|null $resolved_at
 * @property string|null $outcome
 * @property int|null $refund_amount
 * @property int|null $credit_note_id
 * @property-read Order $order
 */
class ReturnRequest extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'type' => ReturnType::class,
            'status' => ReturnStatus::class,
            'preferred_resolution' => ComplaintResolution::class,
            'items' => 'array',
            'photos' => 'array',
            'deadline_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return HasMany<ReturnRequestNote, $this>
     */
    public function notes(): HasMany
    {
        return $this->hasMany(ReturnRequestNote::class)->latest('id');
    }

    /** Adresa fotky od zákazníka v administrácii (súbor je na súkromnom disku). */
    public function photoUrl(int $index): string
    {
        return route('returns.admin.photo', ['returnRequest' => $this->id, 'index' => $index]);
    }

    public function isOverdue(): bool
    {
        return ! $this->status->isClosed() && $this->deadline_at->isPast();
    }

    /** Zostávajúce dni do lehoty (záporné = po lehote). */
    public function daysLeft(): int
    {
        return (int) floor(now()->startOfDay()->diffInDays($this->deadline_at->copy()->startOfDay(), false));
    }

    public function itemsSummary(): string
    {
        return collect($this->items)->map(fn (array $item) => $item['quantity'].' × '.$item['name'])->implode(', ');
    }
}

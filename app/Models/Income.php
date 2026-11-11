<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'price', 'transaction_at', 'note'])]
class Income extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'float',
            'transaction_at' => 'datetime',
        ];
    }

    /**
     * User who owns the income record.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope query to transactions recorded today.
     *
     * @param  Builder<Income>  $query
     * @return Builder<Income>
     */
    public function scopeToday(Builder $query): Builder
    {
        return $query->whereDate('transaction_at', now()->toDateString());
    }

    /**
     * Scope query to transactions recorded in current month.
     *
     * @param  Builder<Income>  $query
     * @return Builder<Income>
     */
    public function scopeThisMonth(Builder $query): Builder
    {
        return $query->whereYear('transaction_at', now()->year)
            ->whereMonth('transaction_at', now()->month);
    }
}

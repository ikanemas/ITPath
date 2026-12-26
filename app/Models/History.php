<?php

namespace App\Models;

use Database\Factories\HistoryFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class History extends Result
{
    /** @use HasFactory<HistoryFactory> */
    use HasFactory;

    protected $table = 'results';

    /**
     * @param  Builder<History>  $query
     */
    public function scopeForUser(Builder $query, User $user): void
    {
        $query->whereHas('attempt', function (Builder $attempts) use ($user): void {
            $attempts->where('user_id', $user->id)->where('status', 'completed');
        });
    }
}

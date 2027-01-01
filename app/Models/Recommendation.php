<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Recommendation extends Model
{
    protected $fillable = [
        'attempt_id', 'career_id', 'correlation_score', 'rank', 'fit_category',
    ];

    protected function casts(): array
    {
        return [
            'correlation_score' => 'decimal:5', 'rank' => 'integer',
        ];
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(Attempt::class);
    }

    public function career(): BelongsTo
    {
        return $this->belongsTo(Career::class)->withTrashed();
    }
}

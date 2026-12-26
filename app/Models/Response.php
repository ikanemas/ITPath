<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Response extends Model
{
    protected $fillable = ['attempt_id', 'sfip60_id', 'response_value'];

    protected function casts(): array
    {
        return [
            'response_value' => 'integer',
        ];
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(Attempt::class);
    }

    public function sfip60(): BelongsTo
    {
        return $this->belongsTo(
            SFIP60::class, 'sfip60_id'
        );
    }
}

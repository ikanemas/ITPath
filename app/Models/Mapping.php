<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Mapping extends Model
{
    protected $fillable = [
        'career_id', 'emasco_code', 'emasco_title', 'mapping_notes',
    ];

    public function career(): BelongsTo
    {
        return $this->belongsTo(Career::class);
    }

    public function officialUrl(): string
    {
        return 'https://emasco.mohr.gov.my/masco/'.rawurlencode($this->emasco_code);
    }
}

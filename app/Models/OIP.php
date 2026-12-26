<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OIP extends Model
{
    protected $table='oip';
    protected $fillable = ['career_id','realistic','investigative','artistic','social','enterprising','conventional','onet_version','source_reference'];
    protected function casts(): array{
        return[
            'realistic'=>'decimal:2',
            'investigative'=>'decimal:2',
            'artistic'=>'decimal:2',
            'social'=>'decimal:2',
            'enterprising'=>'decimal:2',
            'conventional'=>'decimal:2',
        ];
    }
    public function career(): BelongsTo
    {
        return $this->belongsTo(Career::class);
    }
}

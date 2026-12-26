<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Career extends Model
{
    protected $fillable = ['name', 'onet_soc_code', 'description', 'is_active'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function interestProfile(): HasOne
    {
        return $this->hasOne(OIP::class);
    }

    public function mapping(): HasOne
    {
        return $this->hasOne(Mapping::class);
    }

    public function recommendations(): HasMany
    {
        return $this->hasMany(Recommendation::class);
    }

    public function informationUrl(): string
    {
        return route('information').'#career-'.$this->id;
    }
}

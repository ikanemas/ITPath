<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Career extends Model
{
    use SoftDeletes;

    protected $fillable = ['name', 'onet_soc_code', 'description', 'is_active', 'catalogue_group', 'selection_basis'];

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

    public function skills(): HasMany
    {
        return $this->hasMany(CareerSkill::class)->orderByDesc('importance')->orderByDesc('in_demand')->orderByDesc('hot_technology')->orderBy('name');
    }

    public function informationUrl(): string
    {
        return route('information').'#career-'.$this->id;
    }
}

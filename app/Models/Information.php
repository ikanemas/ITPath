<?php

namespace App\Models;

use Database\Factories\InformationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Information extends Model
{
    /** @use HasFactory<InformationFactory> */
    use HasFactory;

    protected $table = 'information';

    protected $fillable = ['slug', 'title', 'body', 'items'];

    public function scopeInDisplayOrder(Builder $query): Builder
    {
        return $query->orderBy('position')->orderBy('id');
    }

    protected function casts(): array
    {
        return ['items' => 'array'];
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SFIP60 extends Model
{
    protected $table = 'sfip60';

    protected $fillable = ['question_text', 'riasec_type', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function responses(): HasMany
    {
        return $this->hasMany(Response::class);
    }
}

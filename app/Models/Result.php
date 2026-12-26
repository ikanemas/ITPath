<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Result extends Model
{
    protected $fillable = [
        'attempt_id', 'r_score', 'i_score', 'a_score', 's_score', 'e_score', 'c_score', 'high_point_code',
    ];

    protected static function booted(): void
    {
        static::saving(function (Result $result): void {
            $result->high_point_code = $result->calculateHighPointCode();
        });
    }

    public function calculateHighPointCode(): string
    {
        $scores = [
            'R' => $this->r_score,
            'I' => $this->i_score,
            'A' => $this->a_score,
            'S' => $this->s_score,
            'E' => $this->e_score,
            'C' => $this->c_score,
        ];

        $highestCategories = collect($scores)
            ->sortDesc()
            ->keys()
            ->take(3)
            ->all();

        return implode('', array_intersect(array_keys($scores), $highestCategories));
    }

    protected function casts(): array
    {
        return [
            'r_score' => 'integer',
            'i_score' => 'integer',
            'a_score' => 'integer',
            's_score' => 'integer',
            'e_score' => 'integer',
            'c_score' => 'integer',
        ];
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(Attempt::class);
    }
}

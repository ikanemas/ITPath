<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CareerSkill extends Model
{
    protected $fillable = [
        'source_key', 'kind', 'element_id', 'name', 'description', 'category',
        'importance', 'level', 'importance_suppressed', 'level_suppressed',
        'level_not_relevant', 'hot_technology', 'in_demand', 'date_updated',
        'domain_source', 'source_version',
    ];

    protected function casts(): array
    {
        return [
            'importance' => 'float', 'level' => 'float',
            'importance_suppressed' => 'boolean', 'level_suppressed' => 'boolean',
            'level_not_relevant' => 'boolean', 'hot_technology' => 'boolean',
            'in_demand' => 'boolean',
        ];
    }

    public function career(): BelongsTo
    {
        return $this->belongsTo(Career::class);
    }

    /** @return array<string, mixed> */
    public function reference(): array
    {
        return [
            'name' => $this->name, 'kind' => $this->kind,
            'description' => $this->description, 'category' => $this->category,
            'importance' => $this->importance_suppressed ? null : $this->importance,
            'level' => $this->level_suppressed || $this->level_not_relevant ? null : $this->level,
            'importance_suppressed' => $this->importance_suppressed,
            'level_suppressed' => $this->level_suppressed,
            'level_not_relevant' => $this->level_not_relevant,
            'hot_technology' => $this->hot_technology, 'in_demand' => $this->in_demand,
            'source_version' => $this->source_version,
            'date_updated' => $this->date_updated,
        ];
    }
}

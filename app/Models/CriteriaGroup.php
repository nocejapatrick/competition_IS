<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CriteriaGroup extends Model
{
    use HasFactory;

    protected $fillable = [
        'event_id',
        'name',
        'sequence',
        'weight',
        'calculation_method',
    ];

    protected function casts(): array
    {
        return [
            'weight' => 'decimal:2',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function criteriaItems(): HasMany
    {
        return $this->hasMany(CriteriaItem::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CriteriaItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'criteria_group_id',
        'name',
        'description',
        'max_points',
    ];

    public function criteriaGroup(): BelongsTo
    {
        return $this->belongsTo(CriteriaGroup::class);
    }

    public function scores(): HasMany
    {
        return $this->hasMany(Score::class);
    }
}

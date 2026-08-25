<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Contestant extends Model
{
    use HasFactory;

    protected $fillable = [
        'event_id',
        'name',
        'metadata',
        'avatar_url',
        'avatar_focal_x',
        'avatar_focal_y',
        'number',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'avatar_focal_x' => 'decimal:2',
            'avatar_focal_y' => 'decimal:2',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function scores(): HasMany
    {
        return $this->hasMany(Score::class);
    }
}

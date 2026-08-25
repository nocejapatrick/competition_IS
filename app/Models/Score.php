<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Score extends Model
{
    use HasFactory;

    protected $fillable = [
        'judge_id',
        'contestant_id',
        'criteria_item_id',
        'score_given',
    ];

    protected function casts(): array
    {
        return [
            'score_given' => 'decimal:2',
        ];
    }

    public function judge(): BelongsTo
    {
        return $this->belongsTo(Judge::class);
    }

    public function contestant(): BelongsTo
    {
        return $this->belongsTo(Contestant::class);
    }

    public function criteriaItem(): BelongsTo
    {
        return $this->belongsTo(CriteriaItem::class);
    }
}

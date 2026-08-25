<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Event extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'type',
        'status',
    ];

    public function contestants(): HasMany
    {
        return $this->hasMany(Contestant::class);
    }

    public function judges(): HasMany
    {
        return $this->hasMany(Judge::class);
    }

    public function criteriaGroups(): HasMany
    {
        return $this->hasMany(CriteriaGroup::class)->orderBy('sequence');
    }

    public function criteriaItems(): HasManyThrough
    {
        return $this->hasManyThrough(CriteriaItem::class, CriteriaGroup::class);
    }

    public function locks(): HasManyThrough
    {
        return $this->hasManyThrough(JudgeLock::class, Judge::class);
    }

    /**
     * True once a judge has locked at least one contestant. A locked
     * contestant's scorecard spans every round, so once this is true the
     * whole event's criteria structure freezes — editing weights, methods,
     * or criteria items after that could retroactively invalidate scores a
     * judge has already finalized.
     */
    public function hasAnyLockedContestant(): bool
    {
        return $this->locks()->whereNotNull('locked_at')->exists();
    }

    /**
     * True once every active judge has locked every contestant. An event
     * with no contestants, no active judges, or no criteria yet is not
     * "complete" — there's nothing to have finalized.
     */
    public function allRoundsLocked(): bool
    {
        $activeJudgeCount = $this->judges()->where('status', 'active')->count();
        $contestantCount = $this->contestants()->count();

        if ($activeJudgeCount === 0 || $contestantCount === 0 || ! $this->criteriaGroups()->exists()) {
            return false;
        }

        $lockedCount = $this->locks()
            ->where('judges.status', 'active')
            ->whereNotNull('judge_locks.locked_at')
            ->count();

        return $lockedCount >= $activeJudgeCount * $contestantCount;
    }
}

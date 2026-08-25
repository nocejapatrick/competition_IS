<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Contestant;
use App\Models\CriteriaGroup;
use App\Models\Event;
use App\Models\Score;
use Illuminate\Support\Collection;

class ScoringTabulationService
{
    private const SCALE = 6;

    public function leaderboard(Event $event): array
    {
        $groups = $event->criteriaGroups()->with('criteriaItems')->get();

        return $event->contestants()
            ->orderBy('number')
            ->get()
            ->map(fn (Contestant $contestant) => $this->tabulateContestant($contestant, $groups))
            ->sortByDesc(fn (array $row) => $row['total'])
            ->values()
            ->all();
    }

    public function tabulateContestant(Contestant $contestant, ?Collection $groups = null): array
    {
        $groups ??= $contestant->event->criteriaGroups()->with('criteriaItems')->get();

        $breakdown = [];
        $total = '0';

        foreach ($groups as $group) {
            [$weightedPointsRaw, $row] = $this->tabulateGroup($contestant, $group);
            $breakdown[] = $row;
            $total = bcadd($total, $weightedPointsRaw, self::SCALE);
        }

        return [
            'contestant_id' => $contestant->id,
            'contestant_name' => $contestant->name,
            'contestant_number' => $contestant->number,
            'breakdown' => $breakdown,
            'total' => round((float) $total, 2),
        ];
    }

    /**
     * @return array{0: string, 1: array}
     */
    private function tabulateGroup(Contestant $contestant, CriteriaGroup $group): array
    {
        $criteriaItemIds = $group->criteriaItems->pluck('id');
        $maxPointsPerJudge = (string) $group->criteriaItems->sum('max_points');

        $judgeTotals = Score::query()
            ->where('contestant_id', $contestant->id)
            ->whereIn('criteria_item_id', $criteriaItemIds)
            ->selectRaw('judge_id, SUM(score_given) as judge_total')
            ->groupBy('judge_id')
            ->pluck('judge_total')
            ->map(static fn ($value) => (string) $value);

        [$rawScore, $basisMax] = $group->calculation_method === 'olympic_average'
            ? $this->olympicAverage($judgeTotals, $maxPointsPerJudge)
            : $this->totalSum($judgeTotals, $maxPointsPerJudge);

        $percentage = bccomp($basisMax, '0', self::SCALE) === 0
            ? '0'
            : bcdiv($rawScore, $basisMax, self::SCALE);

        $weightedPointsRaw = bcmul($percentage, (string) $group->weight, self::SCALE);

        $row = [
            'criteria_group_id' => $group->id,
            'criteria_group_name' => $group->name,
            'calculation_method' => $group->calculation_method,
            'weight' => (float) $group->weight,
            'judges_tallied' => $judgeTotals->count(),
            'raw_score' => round((float) $rawScore, 2),
            'weighted_points' => round((float) $weightedPointsRaw, 2),
        ];

        return [$weightedPointsRaw, $row];
    }

    /**
     * Drop the highest and lowest per-judge totals for this contestant/group,
     * then average the remainder. Falls back to a plain average when there
     * are two or fewer judges, since nothing is left to trim.
     *
     * @return array{0: string, 1: string} [rawScore, basisMax]
     */
    private function olympicAverage(Collection $judgeTotals, string $maxPointsPerJudge): array
    {
        $values = $judgeTotals->values();

        if ($values->count() <= 2) {
            $sum = $values->reduce(
                static fn (string $carry, string $value) => bcadd($carry, $value, self::SCALE),
                '0'
            );
            $count = max($values->count(), 1);

            return [bcdiv($sum, (string) $count, self::SCALE), $maxPointsPerJudge];
        }

        $sorted = $values->sort(static fn (string $a, string $b) => bccomp($a, $b, self::SCALE))->values();
        $trimmed = $sorted->slice(1, $sorted->count() - 2);

        $sum = $trimmed->reduce(
            static fn (string $carry, string $value) => bcadd($carry, $value, self::SCALE),
            '0'
        );

        return [bcdiv($sum, (string) $trimmed->count(), self::SCALE), $maxPointsPerJudge];
    }

    /**
     * Sums every judge's total outright rather than averaging them, so the
     * basis max scales with the number of judges who actually scored.
     *
     * @return array{0: string, 1: string} [rawScore, basisMax]
     */
    private function totalSum(Collection $judgeTotals, string $maxPointsPerJudge): array
    {
        $sum = $judgeTotals->reduce(
            static fn (string $carry, string $value) => bcadd($carry, $value, self::SCALE),
            '0'
        );

        $basisMax = bcmul($maxPointsPerJudge, (string) max($judgeTotals->count(), 1), self::SCALE);

        return [$sum, $basisMax];
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// A judge now locks a contestant's whole ballot (every round) in one action
// instead of locking each round separately, so judge_locks collapses from
// one row per (judge, round, contestant) to one row per (judge, contestant).
// A contestant only carries over as locked if every one of that event's
// rounds was already locked for that judge — a partially-locked judge (some
// rounds locked, others not) reopens as unlocked, since that state can't be
// expressed under the new single-lock-per-contestant model.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('judge_locks', function (Blueprint $table) {
            $table->dropUnique('judge_locks_judge_group_contestant_unique');
            $table->dropForeign(['criteria_group_id']);
        });

        $groupCountsByEvent = DB::table('criteria_groups')
            ->select('event_id', DB::raw('count(*) as cnt'))
            ->groupBy('event_id')
            ->pluck('cnt', 'event_id');

        $eventIdByJudge = DB::table('judges')->pluck('event_id', 'id');

        $existingRows = DB::table('judge_locks')->get();
        DB::table('judge_locks')->delete();

        Schema::table('judge_locks', function (Blueprint $table) {
            $table->dropColumn('criteria_group_id');
        });

        $collapsed = $existingRows->groupBy(fn ($row) => $row->judge_id.':'.$row->contestant_id);

        foreach ($collapsed as $rows) {
            $first = $rows->first();
            $eventId = $eventIdByJudge[$first->judge_id] ?? null;
            $requiredGroups = $eventId !== null ? ($groupCountsByEvent[$eventId] ?? 0) : 0;

            $allLocked = $requiredGroups > 0
                && $rows->count() === $requiredGroups
                && $rows->every(fn ($row) => $row->locked_at !== null);

            DB::table('judge_locks')->insert([
                'judge_id' => $first->judge_id,
                'contestant_id' => $first->contestant_id,
                'locked_at' => $allLocked ? $rows->max('locked_at') : null,
                'created_at' => $rows->min('created_at'),
                'updated_at' => now(),
            ]);
        }

        Schema::table('judge_locks', function (Blueprint $table) {
            $table->unique(['judge_id', 'contestant_id'], 'judge_locks_judge_contestant_unique');
        });
    }

    public function down(): void
    {
        Schema::table('judge_locks', function (Blueprint $table) {
            $table->dropUnique('judge_locks_judge_contestant_unique');
            $table->foreignId('criteria_group_id')->nullable()->after('judge_id')->constrained()->cascadeOnDelete();
        });
    }
};

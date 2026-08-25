<?php

use App\Models\CriteriaGroup;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Locking moves from "per judge, per round" to "per judge, per round,
     * per contestant" — a judge now locks each contestant's scorecard
     * individually instead of the whole round at once. Existing lock rows
     * predate contestant-level scoping, so each one is expanded into a row
     * per contestant that actually existed in that round's event at the
     * time, preserving the original locked_at timestamp. This keeps
     * already-finalized rounds finalized under the new model instead of
     * silently reopening a completed competition's results.
     */
    public function up(): void
    {
        Schema::table('judge_locks', function (Blueprint $table) {
            $table->foreignId('contestant_id')->nullable()->after('judge_id')->constrained()->cascadeOnDelete();
        });

        Schema::table('judge_locks', function (Blueprint $table) {
            // judge_id's foreign key currently relies on the composite unique
            // index below as its only covering index (no dedicated single-
            // column index exists) — MySQL refuses to drop that index while
            // the FK depends on it, so give judge_id its own index first.
            $table->index('judge_id');
        });

        Schema::table('judge_locks', function (Blueprint $table) {
            $table->dropUnique('judge_locks_judge_id_criteria_group_id_unique');
        });

        $existingLocks = DB::table('judge_locks')->get();

        foreach ($existingLocks as $lock) {
            $group = CriteriaGroup::find($lock->criteria_group_id);
            $contestantIds = $group?->event?->contestants->pluck('id') ?? collect();

            foreach ($contestantIds as $contestantId) {
                DB::table('judge_locks')->insert([
                    'judge_id' => $lock->judge_id,
                    'criteria_group_id' => $lock->criteria_group_id,
                    'contestant_id' => $contestantId,
                    'locked_at' => $lock->locked_at,
                    'created_at' => $lock->created_at,
                    'updated_at' => $lock->updated_at,
                ]);
            }

            DB::table('judge_locks')->where('id', $lock->id)->delete();
        }

        Schema::table('judge_locks', function (Blueprint $table) {
            $table->unsignedBigInteger('contestant_id')->nullable(false)->change();
            $table->unique(['judge_id', 'criteria_group_id', 'contestant_id'], 'judge_locks_judge_group_contestant_unique');
        });
    }

    public function down(): void
    {
        Schema::table('judge_locks', function (Blueprint $table) {
            $table->dropUnique('judge_locks_judge_group_contestant_unique');
            $table->dropConstrainedForeignId('contestant_id');
            $table->unique(['judge_id', 'criteria_group_id'], 'judge_locks_judge_id_criteria_group_id_unique');
        });
    }
};

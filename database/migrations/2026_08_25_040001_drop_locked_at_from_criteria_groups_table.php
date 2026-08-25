<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Locking moved from per-round to per-contestant (a single lock now
// covers every round for that contestant), so a round can no longer be
// "finalized" independently of another — the frozen/editable state lives
// on the event as a whole instead (Event::hasAnyLockedContestant()).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('criteria_groups', function (Blueprint $table) {
            $table->dropColumn('locked_at');
        });
    }

    public function down(): void
    {
        Schema::table('criteria_groups', function (Blueprint $table) {
            $table->timestamp('locked_at')->nullable()->after('calculation_method');
        });
    }
};

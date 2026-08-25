<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('criteria_groups', function (Blueprint $table) {
            $table->unsignedInteger('sequence')->default(0)->after('event_id');
        });

        DB::table('criteria_groups')
            ->select('id', 'event_id')
            ->orderBy('event_id')
            ->orderBy('id')
            ->get()
            ->groupBy('event_id')
            ->each(function ($groups) {
                foreach ($groups->values() as $index => $group) {
                    DB::table('criteria_groups')
                        ->where('id', $group->id)
                        ->update(['sequence' => $index + 1]);
                }
            });

        Schema::table('criteria_groups', function (Blueprint $table) {
            $table->index(['event_id', 'sequence']);
        });
    }

    public function down(): void
    {
        Schema::table('criteria_groups', function (Blueprint $table) {
            $table->dropIndex(['event_id', 'sequence']);
            $table->dropColumn('sequence');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Round activation ("Set Live") is gone — judges now see every round's
// criteria for a contestant at once instead of one admin-selected round.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropConstrainedForeignId('current_criteria_group_id');
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->foreignId('current_criteria_group_id')
                ->nullable()
                ->after('status')
                ->constrained('criteria_groups')
                ->nullOnDelete();
        });
    }
};

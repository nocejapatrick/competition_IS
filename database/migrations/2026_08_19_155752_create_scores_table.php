<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('judge_id')->constrained()->cascadeOnDelete();
            $table->foreignId('contestant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('criteria_item_id')->constrained()->cascadeOnDelete();
            $table->decimal('score_given', 5, 2);
            $table->timestamps();

            $table->unique(['judge_id', 'contestant_id', 'criteria_item_id'], 'scores_judge_contestant_criteria_unique');
            $table->index('contestant_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scores');
    }
};

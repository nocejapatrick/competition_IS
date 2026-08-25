<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('criteria_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('criteria_group_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedInteger('max_points');
            $table->timestamps();

            $table->index('criteria_group_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('criteria_items');
    }
};

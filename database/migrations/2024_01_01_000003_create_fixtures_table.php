<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fixtures', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('api_id')->unique();
            $table->foreignId('league_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('season');
            $table->string('round')->nullable();
            $table->foreignId('home_team_id')->constrained('teams')->cascadeOnDelete();
            $table->foreignId('away_team_id')->constrained('teams')->cascadeOnDelete();
            $table->timestamp('match_date');
            $table->string('status')->default('NS'); // NS, 1H, HT, 2H, FT, etc
            $table->string('status_long')->nullable();
            $table->unsignedTinyInteger('elapsed')->nullable();
            $table->unsignedTinyInteger('home_goals')->nullable();
            $table->unsignedTinyInteger('away_goals')->nullable();
            $table->unsignedTinyInteger('home_goals_ht')->nullable();
            $table->unsignedTinyInteger('away_goals_ht')->nullable();
            $table->string('venue')->nullable();
            $table->string('referee')->nullable();
            $table->json('statistics')->nullable();
            $table->json('events')->nullable();
            $table->json('lineups')->nullable();
            $table->timestamps();

            $table->index('match_date');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fixtures');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('predictions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fixture_id')->constrained()->cascadeOnDelete();
            $table->float('home_win_prob')->default(0);
            $table->float('draw_prob')->default(0);
            $table->float('away_win_prob')->default(0);
            $table->float('over_15_prob')->default(0);
            $table->float('over_25_prob')->default(0);
            $table->float('over_35_prob')->default(0);
            $table->float('btts_prob')->default(0);
            $table->string('predicted_outcome')->nullable(); // HOME, DRAW, AWAY
            $table->string('predicted_score')->nullable(); // 2-1
            $table->unsignedTinyInteger('confidence')->default(0); // 1-5
            $table->string('risk_level')->default('medium'); // low, medium, high
            $table->json('poisson_data')->nullable();
            $table->json('elo_data')->nullable();
            $table->json('form_data')->nullable();
            $table->json('h2h_data')->nullable();
            $table->json('correct_scores')->nullable();
            $table->text('ai_analysis')->nullable();
            $table->json('ai_key_factors')->nullable();

            // Phase 1: Premium Engine fields
            $table->float('xg_home')->nullable();          // Expected Goals home
            $table->float('xg_away')->nullable();          // Expected Goals away
            $table->unsignedTinyInteger('home_strength')->nullable();  // 0-100
            $table->unsignedTinyInteger('away_strength')->nullable();  // 0-100
            $table->unsignedTinyInteger('home_attack_score')->nullable();  // 0-100
            $table->unsignedTinyInteger('home_defense_score')->nullable(); // 0-100
            $table->unsignedTinyInteger('away_attack_score')->nullable();  // 0-100
            $table->unsignedTinyInteger('away_defense_score')->nullable(); // 0-100
            $table->unsignedTinyInteger('confidence_score')->nullable(); // 0-100
            $table->json('confidence_breakdown')->nullable(); // {form: 80, h2h: 60, ...}
            $table->json('home_goal_trend')->nullable();  // [2,1,3,0,1,...]
            $table->json('away_goal_trend')->nullable();  // [0,2,1,1,3,...]
            $table->float('home_clean_sheet_rate')->nullable();
            $table->float('away_clean_sheet_rate')->nullable();
            $table->float('home_over25_rate')->nullable();
            $table->float('away_over25_rate')->nullable();

            $table->boolean('is_correct')->nullable();
            $table->string('actual_outcome')->nullable();
            $table->timestamps();

            $table->unique('fixture_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('predictions');
    }
};

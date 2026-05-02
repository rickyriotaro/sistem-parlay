<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parlays', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->float('total_probability')->default(0);
            $table->float('combined_odds')->default(0);
            $table->unsignedTinyInteger('confidence')->default(0);
            $table->string('risk_level')->default('medium');
            $table->string('status')->default('pending'); // pending, won, lost, partial
            $table->string('type')->default('custom'); // custom, recommended_safe, recommended_value, recommended_bold
            $table->unsignedInteger('legs_count')->default(0);
            $table->unsignedInteger('legs_won')->default(0);
            $table->timestamps();
        });

        Schema::create('parlay_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parlay_id')->constrained()->cascadeOnDelete();
            $table->foreignId('prediction_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fixture_id')->constrained()->cascadeOnDelete();
            $table->string('bet_type'); // 1x2, over_under, btts
            $table->string('bet_pick'); // home, draw, away, over_25, under_25, btts_yes, btts_no
            $table->float('probability')->default(0);
            $table->float('odds')->default(0);
            $table->string('status')->default('pending'); // pending, won, lost
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('parlay_items');
        Schema::dropIfExists('parlays');
    }
};

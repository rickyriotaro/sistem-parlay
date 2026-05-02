<?php

namespace App\Console\Commands;

use App\Models\Fixture;
use App\Models\Prediction;
use App\Services\ParlayService;
use Illuminate\Console\Command;

class UpdateParlays extends Command
{
    protected $signature = 'football:update-parlays';
    protected $description = 'Update prediction results and parlay status from finished matches';

    public function handle(ParlayService $parlayService): int
    {
        $this->info('🔄 Updating prediction & parlay results...');

        // 1. Update prediction results for finished matches
        $finishedFixtures = Fixture::where('status', 'FT')
            ->whereHas('prediction', function ($q) {
                $q->whereNull('is_correct');
            })
            ->with(['prediction', 'homeTeam', 'awayTeam'])
            ->get();

        $predCount = 0;
        foreach ($finishedFixtures as $fixture) {
            $prediction = $fixture->prediction;
            if (!$prediction) continue;

            // Determine actual outcome
            $actualOutcome = null;
            if ($fixture->home_goals > $fixture->away_goals) {
                $actualOutcome = 'HOME';
            } elseif ($fixture->home_goals < $fixture->away_goals) {
                $actualOutcome = 'AWAY';
            } else {
                $actualOutcome = 'DRAW';
            }

            $isCorrect = $prediction->predicted_outcome === $actualOutcome;

            $prediction->update([
                'actual_outcome' => $actualOutcome,
                'is_correct' => $isCorrect,
            ]);

            $this->line("  " . ($isCorrect ? '✅' : '❌') . " {$fixture->homeTeam->name} {$fixture->home_goals}-{$fixture->away_goals} {$fixture->awayTeam->name} (Predicted: {$prediction->predicted_outcome})");

            $predCount++;
        }

        $this->info("📊 Updated {$predCount} predictions");

        // 2. Update parlay items and parlay status
        $parlayCount = $parlayService->updateAllParlayResults();

        $this->info("🎰 Updated {$parlayCount} parlays");
        $this->info('✅ Done!');

        return 0;
    }
}

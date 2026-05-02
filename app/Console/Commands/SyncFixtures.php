<?php

namespace App\Console\Commands;

use App\Models\League;
use App\Models\Team;
use App\Models\Fixture;
use App\Services\ApiFootballService;
use App\Services\PredictionEngine;
use Illuminate\Console\Command;
use Carbon\Carbon;

class SyncFixtures extends Command
{
    protected $signature = 'football:sync-fixtures
        {--date= : Specific date (Y-m-d)}
        {--league= : League API ID}
        {--days=3 : Number of days ahead to sync}
        {--past=3 : Number of past days to sync results}
        {--predict : Also generate predictions for upcoming}
        {--by-date : Fetch by date instead of per league (uses fewer API calls)}';

    protected $description = 'Sync fixtures (matches) from API-Football';

    public function handle(ApiFootballService $api, PredictionEngine $engine): int
    {
        $this->info('🔄 Syncing fixtures...');

        $leagueFilter = $this->option('league');
        $daysAhead = (int) $this->option('days');
        $daysPast = (int) $this->option('past');
        $shouldPredict = $this->option('predict');
        $byDate = $this->option('by-date') || !$leagueFilter;

        // Get active league api_ids for filtering
        $activeLeagueApiIds = League::where('is_active', true)->pluck('api_id', 'id')->toArray();
        $activeLeaguesMap = League::where('is_active', true)->get()->keyBy('api_id');

        if (empty($activeLeagueApiIds)) {
            $this->warn('⚠️  No active leagues. Run football:sync-leagues first.');
            return 1;
        }

        $fixtureCount = 0;

        if ($byDate) {
            // Fetch by date - uses fewer API calls
            $startDate = $this->option('date')
                ? Carbon::parse($this->option('date'))
                : now()->subDays($daysPast);
            $endDate = $this->option('date')
                ? Carbon::parse($this->option('date'))
                : now()->addDays($daysAhead);

            $currentDate = $startDate->copy();
            while ($currentDate <= $endDate) {
                $dateStr = $currentDate->format('Y-m-d');
                $this->line("  📅 Fetching {$dateStr}...");

                $fixtures = $api->getFixturesByDate($dateStr);
                if ($fixtures) {
                    foreach ($fixtures as $data) {
                        $leagueApiId = $data['league']['id'] ?? null;

                        // Only process active leagues
                        if (!isset($activeLeaguesMap[$leagueApiId])) {
                            continue;
                        }

                        $league = $activeLeaguesMap[$leagueApiId];
                        $saved = $this->saveFixture($data, $league, $engine);
                        if ($saved) $fixtureCount++;
                    }
                }

                $currentDate->addDay();
            }
        } else {
            // Fetch per league
            foreach ($activeLeaguesMap as $league) {
                if ($leagueFilter && $league->api_id != $leagueFilter) continue;

                $season = $league->current_season;
                if (!$season) continue;

                $this->line("  📋 {$league->name} ({$league->country}) - Season {$season}");

                $from = $this->option('date')
                    ? Carbon::parse($this->option('date'))
                    : now()->subDays($daysPast);
                $to = $this->option('date')
                    ? Carbon::parse($this->option('date'))
                    : now()->addDays($daysAhead);

                $fixtures = $api->getFixturesByLeague(
                    $league->api_id, $season,
                    $from->format('Y-m-d'), $to->format('Y-m-d')
                );

                if (!$fixtures) continue;

                foreach ($fixtures as $data) {
                    $saved = $this->saveFixture($data, $league, $engine);
                    if ($saved) $fixtureCount++;
                }
            }
        }

        $this->info("✅ Synced {$fixtureCount} fixtures");

        // Generate predictions
        if ($shouldPredict) {
            $this->info('🧠 Generating predictions...');
            $upcoming = Fixture::where('status', 'NS')
                ->where('match_date', '>=', now())
                ->where('match_date', '<=', now()->addDays($daysAhead))
                ->whereHas('league', fn($q) => $q->where('is_active', true))
                ->get();

            $predCount = 0;
            $bar = $this->output->createProgressBar($upcoming->count());
            $bar->start();

            foreach ($upcoming as $fixture) {
                $prediction = $engine->predict($fixture);
                if ($prediction) $predCount++;
                $bar->advance();
            }

            $bar->finish();
            $this->newLine();
            $this->info("✅ Generated {$predCount} predictions");
        }

        return 0;
    }

    protected function saveFixture(array $data, League $league, PredictionEngine $engine): bool
    {
        $fixtureData = $data['fixture'] ?? [];
        $leagueData = $data['league'] ?? [];
        $teamsData = $data['teams'] ?? [];
        $goalsData = $data['goals'] ?? [];
        $scoreData = $data['score'] ?? [];

        $homeTeam = $this->ensureTeam($teamsData['home'] ?? []);
        $awayTeam = $this->ensureTeam($teamsData['away'] ?? []);

        if (!$homeTeam || !$awayTeam) return false;

        $matchDate = isset($fixtureData['date'])
            ? Carbon::parse($fixtureData['date'])
            : null;

        $status = $fixtureData['status']['short'] ?? 'NS';
        $season = $leagueData['season'] ?? $league->current_season;

        $fixture = Fixture::updateOrCreate(
            ['api_id' => $fixtureData['id']],
            [
                'league_id' => $league->id,
                'season' => $season,
                'round' => $leagueData['round'] ?? null,
                'home_team_id' => $homeTeam->id,
                'away_team_id' => $awayTeam->id,
                'match_date' => $matchDate,
                'status' => $status,
                'status_long' => $fixtureData['status']['long'] ?? null,
                'elapsed' => $fixtureData['status']['elapsed'] ?? null,
                'home_goals' => $goalsData['home'] ?? null,
                'away_goals' => $goalsData['away'] ?? null,
                'home_goals_ht' => $scoreData['halftime']['home'] ?? null,
                'away_goals_ht' => $scoreData['halftime']['away'] ?? null,
                'venue' => $fixtureData['venue']['name'] ?? null,
                'referee' => $fixtureData['referee'] ?? null,
            ]
        );

        if ($status === 'FT') {
            $engine->updateEloRatings($fixture);
        }

        return true;
    }

    protected function ensureTeam(array $teamData): ?Team
    {
        if (empty($teamData['id'])) return null;

        return Team::firstOrCreate(
            ['api_id' => $teamData['id']],
            [
                'name' => $teamData['name'] ?? 'Unknown',
                'logo' => $teamData['logo'] ?? null,
            ]
        );
    }
}

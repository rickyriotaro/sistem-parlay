<?php

namespace App\Console\Commands;

use App\Models\League;
use App\Models\Standing;
use App\Models\Team;
use App\Services\ApiFootballService;
use Illuminate\Console\Command;

class SyncStandings extends Command
{
    protected $signature = 'football:sync-standings {--league= : League API ID}';
    protected $description = 'Sync league standings from API-Football';

    public function handle(ApiFootballService $api): int
    {
        $this->info('🔄 Syncing standings...');

        $leagues = League::where('is_active', true)
            ->where('type', 'League')
            ->get();

        $leagueFilter = $this->option('league');
        $count = 0;

        foreach ($leagues as $league) {
            if ($leagueFilter && $league->api_id != $leagueFilter) continue;
            if (!$league->current_season) continue;

            $this->line("  📊 {$league->name}");

            // Try current season first, then previous season (free tier limitation)
            $season = $league->current_season;
            $standingsData = $api->getStandings($league->api_id, $season);

            if (!$standingsData || empty($standingsData)) {
                $season = $league->current_season - 1;
                $this->line("    Trying season {$season}...");
                $standingsData = $api->getStandings($league->api_id, $season);
            }

            if (!$standingsData || empty($standingsData)) continue;

            foreach ($standingsData as $item) {
                $standings = $item['league']['standings'] ?? [];

                foreach ($standings as $group) {
                    foreach ($group as $entry) {
                        $teamData = $entry['team'] ?? [];
                        if (empty($teamData['id'])) continue;

                        $team = Team::firstOrCreate(
                            ['api_id' => $teamData['id']],
                            [
                                'name' => $teamData['name'] ?? 'Unknown',
                                'logo' => $teamData['logo'] ?? null,
                            ]
                        );

                        $all = $entry['all'] ?? [];

                        Standing::updateOrCreate(
                            [
                                'league_id' => $league->id,
                                'season' => $season,
                                'team_id' => $team->id,
                            ],
                            [
                                'rank' => $entry['rank'] ?? 0,
                                'points' => $entry['points'] ?? 0,
                                'played' => $all['played'] ?? 0,
                                'win' => $all['win'] ?? 0,
                                'draw' => $all['draw'] ?? 0,
                                'lose' => $all['lose'] ?? 0,
                                'goals_for' => $all['goals']['for'] ?? 0,
                                'goals_against' => $all['goals']['against'] ?? 0,
                                'goal_diff' => $entry['goalsDiff'] ?? 0,
                                'form' => $entry['form'] ?? null,
                                'description' => $entry['description'] ?? null,
                            ]
                        );
                        $count++;
                    }
                }
            }
        }

        $this->info("✅ Synced {$count} standing entries");
        return 0;
    }
}

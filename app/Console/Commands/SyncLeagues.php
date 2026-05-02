<?php

namespace App\Console\Commands;

use App\Models\League;
use App\Services\ApiFootballService;
use Illuminate\Console\Command;

class SyncLeagues extends Command
{
    protected $signature = 'football:sync-leagues {--country= : Filter by country}';
    protected $description = 'Sync leagues from API-Football';

    // Popular leagues to prioritize (auto-activate)
    protected array $popularLeagueIds = [
        // ═══ EUROPE — TOP LEAGUES ═══
        39,  // Premier League (England)
        140, // La Liga (Spain)
        135, // Serie A (Italy)
        78,  // Bundesliga (Germany)
        61,  // Ligue 1 (France)

        // ═══ EUROPE — SECOND DIVISIONS ═══
        40,  // Championship (England)
        41,  // League One (England)
        141, // La Liga 2 (Spain)
        136, // Serie B (Italy)
        79,  // 2. Bundesliga (Germany)
        62,  // Ligue 2 (France)

        // ═══ EUROPE — OTHER TOP LEAGUES ═══
        88,  // Eredivisie (Netherlands)
        94,  // Primeira Liga (Portugal)
        144, // Jupiler Pro League (Belgium)
        203, // Süper Lig (Turkey)
        207, // Super League (Switzerland)
        179, // Premiership (Scotland)
        113, // Allsvenskan (Sweden)
        103, // Eliteserien (Norway)
        119, // Superligaen (Denmark)
        244, // Bundesliga (Austria)
        218, // Ekstraklasa (Poland)
        235, // First Division (Czech Republic)
        210, // First League (Croatia)
        197, // Super League 1 (Greece)
        283, // Premier League (Russia)
        333, // Super Liga (Serbia)
        172, // Premiership (Ireland)
        106, // Veikkausliiga (Finland)

        // ═══ UEFA CUP COMPETITIONS ═══
        2,   // UEFA Champions League
        3,   // UEFA Europa League
        848, // UEFA Europa Conference League

        // ═══ SOUTH AMERICA ═══
        71,  // Serie A (Brazil)
        72,  // Serie B (Brazil)
        128, // Liga Profesional Argentina
        239, // Primera División (Colombia)
        268, // Liga 1 (Peru)

        // ═══ NORTH/CENTRAL AMERICA ═══
        253, // MLS (USA)
        262, // Liga MX (Mexico)

        // ═══ ASIA ═══
        290, // Persian Gulf Pro League (Iran)
        291, // Azadegan League (Iran)
        169, // Chinese Super League
        292, // K League 1 (South Korea)
        307, // Saudi Pro League
        188, // Liga 1 (Indonesia)
        274, // J1 League (Japan)
        275, // J2 League (Japan)
        296, // Thai League 1 (Thailand)
        299, // V.League 1 (Vietnam)
        301, // Malaysia Super League
        320, // Indian Super League (India)
        352, // UAE Pro League

        // ═══ AFRICA ═══
        233, // Premier Soccer League (South Africa)
        200, // Egyptian Premier League

        // ═══ OCEANIA ═══
        188, // A-League (Australia)

        // ═══ INTERNATIONAL ═══
        1,   // World Cup
        4,   // Euro Championship
        9,   // Copa America
        29,  // World Cup Qualifiers - South America
        32,  // World Cup Qualifiers - Europe
        960, // Euro Championship Qualification

        // ═══ WOMEN'S ═══
        8,   // Women's World Cup
        705, // Campionato Primavera (Italy)
    ];

    public function handle(ApiFootballService $api): int
    {
        $this->info('🔄 Syncing leagues from API-Football...');

        $country = $this->option('country');
        $leagues = $api->getLeagues(null, $country);

        if (!$leagues) {
            $this->error('❌ Failed to fetch leagues from API');
            return 1;
        }

        $count = 0;
        foreach ($leagues as $data) {
            $league = $data['league'] ?? [];
            $countryData = $data['country'] ?? [];
            $seasons = $data['seasons'] ?? [];

            // Get current season
            $currentSeason = null;
            foreach ($seasons as $season) {
                if ($season['current'] ?? false) {
                    $currentSeason = $season['year'];
                    break;
                }
            }

            League::updateOrCreate(
                ['api_id' => $league['id']],
                [
                    'name' => $league['name'],
                    'type' => $league['type'] ?? null,
                    'logo' => $league['logo'] ?? null,
                    'country' => $countryData['name'] ?? null,
                    'country_code' => $countryData['code'] ?? null,
                    'country_flag' => $countryData['flag'] ?? null,
                    'current_season' => $currentSeason,
                    'is_active' => in_array($league['id'], $this->popularLeagueIds),
                ]
            );
            $count++;
        }

        $this->info("✅ Synced {$count} leagues");
        return 0;
    }
}

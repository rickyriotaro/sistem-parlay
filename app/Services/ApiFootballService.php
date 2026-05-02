<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class ApiFootballService
{
    protected string $baseUrl;
    protected string $apiKey;

    public function __construct()
    {
        $this->baseUrl = config('services.api_football.base_url', 'https://v3.football.api-sports.io');
        $this->apiKey = config('services.api_football.key', '');
    }

    protected function request(string $endpoint, array $params = [], int $cacheTtl = 3600): ?array
    {
        $cacheKey = 'apifootball_' . md5($endpoint . serialize($params));

        return Cache::remember($cacheKey, $cacheTtl, function () use ($endpoint, $params) {
            try {
                $response = Http::withHeaders([
                    'x-apisports-key' => $this->apiKey,
                ])->get($this->baseUrl . '/' . $endpoint, $params);

                if ($response->successful()) {
                    $data = $response->json();
                    if (isset($data['response'])) {
                        return $data['response'];
                    }
                    Log::warning("API-Football: No response key", ['endpoint' => $endpoint, 'data' => $data]);
                    return null;
                }

                Log::error("API-Football error", [
                    'endpoint' => $endpoint,
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                return null;
            } catch (\Exception $e) {
                Log::error("API-Football exception: " . $e->getMessage());
                return null;
            }
        });
    }

    public function getLeagues(string $type = null, string $country = null): ?array
    {
        $params = [];
        if ($type) $params['type'] = $type;
        if ($country) $params['country'] = $country;
        return $this->request('leagues', $params, 86400); // cache 24h
    }

    public function getTeams(int $leagueId, int $season): ?array
    {
        return $this->request('teams', [
            'league' => $leagueId,
            'season' => $season,
        ], 86400);
    }

    public function getTeamInfo(int $teamId): ?array
    {
        $result = $this->request('teams', ['id' => $teamId], 86400);
        return $result[0] ?? null;
    }

    public function getFixtures(array $params): ?array
    {
        return $this->request('fixtures', $params, 300); // cache 5 min
    }

    public function getFixturesByDate(string $date): ?array
    {
        return $this->getFixtures(['date' => $date]);
    }

    public function getFixturesByLeague(int $leagueId, int $season, string $from = null, string $to = null): ?array
    {
        $params = ['league' => $leagueId, 'season' => $season];
        if ($from) $params['from'] = $from;
        if ($to) $params['to'] = $to;
        return $this->getFixtures($params);
    }

    public function getLiveFixtures(): ?array
    {
        return $this->request('fixtures', ['live' => 'all'], 60); // cache 1 min
    }

    public function getFixtureStatistics(int $fixtureId): ?array
    {
        return $this->request('fixtures/statistics', ['fixture' => $fixtureId], 3600);
    }

    public function getFixtureLineups(int $fixtureId): ?array
    {
        return $this->request('fixtures/lineups', ['fixture' => $fixtureId], 3600);
    }

    public function getFixtureEvents(int $fixtureId): ?array
    {
        return $this->request('fixtures/events', ['fixture' => $fixtureId], 3600);
    }

    public function getHeadToHead(int $team1ApiId, int $team2ApiId, int $last = 10): ?array
    {
        return $this->request('fixtures/headtohead', [
            'h2h' => $team1ApiId . '-' . $team2ApiId,
            'last' => $last,
        ], 3600);
    }

    public function getStandings(int $leagueId, int $season): ?array
    {
        return $this->request('standings', [
            'league' => $leagueId,
            'season' => $season,
        ], 3600);
    }

    public function getPredictions(int $fixtureId): ?array
    {
        $result = $this->request('predictions', ['fixture' => $fixtureId], 3600);
        return $result[0] ?? null;
    }

    public function getTeamStatistics(int $teamId, int $leagueId, int $season): ?array
    {
        $result = $this->request('teams/statistics', [
            'team' => $teamId,
            'league' => $leagueId,
            'season' => $season,
        ], 3600);
        return $result; // returns single object, not array
    }

    public function getOdds(int $fixtureId): ?array
    {
        return $this->request('odds', [
            'fixture' => $fixtureId,
        ], 1800);
    }

    public function clearCache(string $endpoint = null): void
    {
        if ($endpoint) {
            // Can't easily clear specific endpoint caches without tracking keys
            // For now, flush all cache
            Cache::flush();
        } else {
            Cache::flush();
        }
    }
}

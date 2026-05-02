<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class GeminiService
{
    protected array $apiKeys;
    protected string $model;
    protected string $baseUrl = 'https://generativelanguage.googleapis.com/v1beta';

    public function __construct()
    {
        $this->apiKeys = config('services.gemini.keys', []);
        $this->model = config('services.gemini.model', 'gemini-2.0-flash');
    }

    /**
     * Check if Gemini is configured
     */
    public function isAvailable(): bool
    {
        return !empty($this->apiKeys);
    }

    /**
     * Get a working API key (auto-failover)
     */
    protected function getApiKey(): ?string
    {
        foreach ($this->apiKeys as $index => $key) {
            if (empty($key)) continue;

            $failKey = "gemini_key_{$index}_failed";
            if (Cache::has($failKey)) continue; // Skip keys that recently failed

            return $key;
        }

        // If all keys flagged as failed, reset and try first one
        foreach ($this->apiKeys as $index => $key) {
            if (!empty($key)) {
                Cache::forget("gemini_key_{$index}_failed");
                return $key;
            }
        }

        return null;
    }

    /**
     * Mark a key as failed (cooldown 15 minutes)
     */
    protected function markKeyFailed(string $key): void
    {
        $index = array_search($key, $this->apiKeys);
        if ($index !== false) {
            Cache::put("gemini_key_{$index}_failed", true, now()->addMinutes(15));
            Log::warning("Gemini API key #{$index} marked as failed, switching to backup");
        }
    }

    /**
     * Analyze a match and generate AI prediction
     */
    public function analyzeMatch(array $matchData): ?array
    {
        if (!$this->isAvailable()) return null;

        $cacheKey = 'gemini_prediction_' . md5(json_encode($matchData));
        if ($cached = Cache::get($cacheKey)) {
            return $cached;
        }

        $prompt = $this->buildMatchPrompt($matchData);

        $response = $this->sendRequest($prompt);
        if (!$response) return null;

        $analysis = $this->parseMatchResponse($response);
        if ($analysis) {
            // Cache for 6 hours
            Cache::put($cacheKey, $analysis, now()->addHours(6));
        }

        return $analysis;
    }

    /**
     * Build the prompt for match analysis
     */
    protected function buildMatchPrompt(array $data): string
    {
        $home = $data['home_team'] ?? 'Home';
        $away = $data['away_team'] ?? 'Away';
        $league = $data['league'] ?? 'Unknown';
        $date = $data['date'] ?? '';

        $homeForm = $data['home_form'] ?? 'N/A';
        $awayForm = $data['away_form'] ?? 'N/A';
        $homePos = $data['home_position'] ?? '?';
        $awayPos = $data['away_position'] ?? '?';
        $h2h = $data['h2h'] ?? 'No data';

        $homeStats = $data['home_stats'] ?? '';
        $awayStats = $data['away_stats'] ?? '';

        return <<<PROMPT
Kamu adalah ahli analisis sepakbola. Analisis pertandingan ini dan berikan prediksi dalam format JSON SAJA (tanpa markdown, tanpa ``` , langsung JSON):

PERTANDINGAN: {$home} vs {$away}
LIGA: {$league}
TANGGAL: {$date}

DATA:
- {$home} form: {$homeForm} | Posisi: #{$homePos}
- {$away} form: {$awayForm} | Posisi: #{$awayPos}
- H2H: {$h2h}
{$homeStats}
{$awayStats}

Berikan response HANYA dalam format JSON ini:
{
    "predicted_winner": "HOME/DRAW/AWAY",
    "home_win_prob": 45,
    "draw_prob": 28,
    "away_win_prob": 27,
    "predicted_score": "2-1",
    "over_25_prob": 60,
    "btts_prob": 55,
    "confidence": 4,
    "risk_level": "low/medium/high",
    "key_factors": ["faktor 1", "faktor 2", "faktor 3"],
    "analysis": "Penjelasan singkat 2-3 kalimat tentang prediksi ini dalam Bahasa Indonesia"
}

PENTING: Response HARUS JSON valid saja, tanpa teks tambahan.
PROMPT;
    }

    /**
     * Send request to Gemini API with failover
     */
    protected function sendRequest(string $prompt): ?string
    {
        $maxRetries = count($this->apiKeys);

        for ($attempt = 0; $attempt < $maxRetries; $attempt++) {
            $apiKey = $this->getApiKey();
            if (!$apiKey) {
                Log::error('No available Gemini API keys');
                return null;
            }

            try {
                $url = "{$this->baseUrl}/models/{$this->model}:generateContent?key={$apiKey}";

                $response = Http::timeout(30)->post($url, [
                    'contents' => [
                        [
                            'parts' => [
                                ['text' => $prompt]
                            ]
                        ]
                    ],
                    'generationConfig' => [
                        'temperature' => 0.3,
                        'maxOutputTokens' => 1024,
                    ]
                ]);

                if ($response->successful()) {
                    $data = $response->json();
                    return $data['candidates'][0]['content']['parts'][0]['text'] ?? null;
                }

                // Rate limited or quota exceeded — try next key
                if (in_array($response->status(), [429, 403, 503])) {
                    Log::warning("Gemini API key rate limited (HTTP {$response->status()}), trying backup...");
                    $this->markKeyFailed($apiKey);
                    continue;
                }

                Log::error("Gemini API error: HTTP {$response->status()}", [
                    'body' => $response->body()
                ]);
                return null;

            } catch (\Exception $e) {
                Log::error("Gemini API exception: {$e->getMessage()}");
                $this->markKeyFailed($apiKey);
                continue;
            }
        }

        return null;
    }

    /**
     * Parse Gemini response into structured data
     */
    protected function parseMatchResponse(?string $response): ?array
    {
        if (!$response) return null;

        try {
            // Clean response — remove markdown code blocks if any
            $cleaned = preg_replace('/```json?\s*/', '', $response);
            $cleaned = preg_replace('/```\s*/', '', $cleaned);
            $cleaned = trim($cleaned);

            $data = json_decode($cleaned, true);

            if (!$data || !isset($data['predicted_winner'])) {
                Log::warning('Gemini response parse failed', ['response' => $response]);
                return null;
            }

            // Normalize
            return [
                'predicted_winner' => strtoupper($data['predicted_winner'] ?? 'HOME'),
                'home_win_prob' => (float) ($data['home_win_prob'] ?? 33),
                'draw_prob' => (float) ($data['draw_prob'] ?? 33),
                'away_win_prob' => (float) ($data['away_win_prob'] ?? 33),
                'predicted_score' => $data['predicted_score'] ?? '1-1',
                'over_25_prob' => (float) ($data['over_25_prob'] ?? 50),
                'btts_prob' => (float) ($data['btts_prob'] ?? 50),
                'confidence' => min(5, max(1, (int) ($data['confidence'] ?? 3))),
                'risk_level' => $data['risk_level'] ?? 'medium',
                'key_factors' => $data['key_factors'] ?? [],
                'analysis' => $data['analysis'] ?? '',
            ];

        } catch (\Exception $e) {
            Log::error("Gemini parse error: {$e->getMessage()}");
            return null;
        }
    }

    /**
     * Batch analyze multiple matches
     */
    public function analyzeMatches(array $matches): array
    {
        $results = [];
        foreach ($matches as $match) {
            $result = $this->analyzeMatch($match);
            if ($result) {
                $results[] = $result;
            }
            // Small delay to avoid rate limiting
            usleep(500000); // 500ms
        }
        return $results;
    }
}

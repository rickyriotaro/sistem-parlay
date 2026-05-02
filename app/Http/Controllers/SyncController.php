<?php

namespace App\Http\Controllers;

use App\Models\League;
use App\Models\Fixture;
use App\Models\Prediction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;

class SyncController extends Controller
{
    /**
     * Show sync status page
     */
    public function index()
    {
        $lastSync = Cache::get('last_sync_time');
        $syncLog = [];

        $logFile = storage_path('logs/sync-fixtures.log');
        if (file_exists($logFile)) {
            $lines = array_slice(file($logFile), -20);
            $syncLog = array_map('trim', $lines);
        }

        // Stats for display
        $stats = [
            'leagues' => League::where('is_active', true)->count(),
            'fixtures' => Fixture::count(),
            'upcoming' => Fixture::where('status', 'NS')->count(),
            'predictions' => Prediction::count(),
        ];

        return view('sync.index', compact('lastSync', 'syncLog', 'stats'));
    }

    /**
     * Start sync via AJAX (returns immediately, runs in background)
     */
    public function syncFixtures(Request $request)
    {
        $days = min((int) $request->get('days', 7), 14);
        $type = $request->get('type', 'fixtures'); // fixtures, standings, all

        // Rate limit
        $cacheKey = "sync_lock_{$type}";
        if (Cache::has($cacheKey)) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'Sync sedang cooldown. Tunggu beberapa menit.'], 429);
            }
            return back()->with('error', '⏳ Sync sedang cooldown.');
        }

        $cooldown = $type === 'all' ? 10 : 5;
        Cache::put($cacheKey, time() + ($cooldown * 60), now()->addMinutes($cooldown));

        // Initialize progress tracking
        $progressKey = 'sync_progress';
        Cache::put($progressKey, [
            'status' => 'starting',
            'type' => $type,
            'percent' => 0,
            'step' => 'Memulai sync...',
            'details' => '',
            'started_at' => now()->toIso8601String(),
            'fixtures_synced' => 0,
            'predictions_generated' => 0,
            'errors' => [],
            'completed' => false,
        ], now()->addMinutes(30));

        try {
            // Step 1: Sync fixtures
            $this->updateProgress($progressKey, 5, 'fetching', 'Mengambil data dari API-Football...', "Range: {$days} hari");

            if ($type === 'all' || $type === 'fixtures') {
                Artisan::call('football:sync-fixtures', [
                    '--by-date' => true,
                    '--predict' => true,
                    '--past' => 1,
                    '--days' => $days,
                ]);

                $output = Artisan::output();
                preg_match('/Synced (\d+) fixtures/', $output, $fMatch);
                preg_match('/Generated (\d+) predictions/', $output, $pMatch);
                $fixturesCount = $fMatch[1] ?? 0;
                $predictionsCount = $pMatch[1] ?? 0;

                $this->updateProgress($progressKey, 60, 'fixtures_done',
                    "Fixtures berhasil di-sync!",
                    "{$fixturesCount} fixtures, {$predictionsCount} prediksi",
                    ['fixtures_synced' => (int)$fixturesCount, 'predictions_generated' => (int)$predictionsCount]
                );
            }

            // Step 2: Sync standings (for all or standings)
            if ($type === 'all' || $type === 'standings') {
                $this->updateProgress($progressKey, 70, 'standings', 'Mengupdate klasemen liga...', '');

                Artisan::call('football:sync-standings');

                $this->updateProgress($progressKey, 85, 'standings_done', 'Klasemen berhasil di-update!', '');
            }

            // Step 3: Update parlays (for all)
            if ($type === 'all') {
                $this->updateProgress($progressKey, 90, 'parlays', 'Mengupdate hasil parlay...', '');
                try {
                    Artisan::call('football:update-parlays');
                } catch (\Exception $e) {
                    // Non-critical
                }
            }

            // Done
            Cache::put('last_sync_time', now()->format('d/m/Y H:i:s'), now()->addDay());

            $progress = Cache::get($progressKey, []);
            $this->updateProgress($progressKey, 100, 'completed', 'Sync selesai! ✅', sprintf(
                '%s fixtures, %s prediksi di-generate',
                $progress['fixtures_synced'] ?? 0,
                $progress['predictions_generated'] ?? 0
            ), ['completed' => true]);

            if ($request->expectsJson()) {
                return response()->json(['success' => true]);
            }

            return back()->with('success', "✅ Sync berhasil!");

        } catch (\Exception $e) {
            Cache::forget($cacheKey);
            $this->updateProgress($progressKey, 0, 'error', 'Sync gagal!', $e->getMessage(), ['completed' => true]);

            if ($request->expectsJson()) {
                return response()->json(['error' => $e->getMessage()], 500);
            }
            return back()->with('error', '❌ Sync gagal: ' . $e->getMessage());
        }
    }

    /**
     * Sync standings only
     */
    public function syncStandings(Request $request)
    {
        $request->merge(['type' => 'standings']);
        return $this->syncFixtures($request);
    }

    /**
     * Full sync
     */
    public function syncAll(Request $request)
    {
        $request->merge(['type' => 'all', 'days' => 10]);
        return $this->syncFixtures($request);
    }

    /**
     * AJAX: Get current sync progress
     */
    public function progress()
    {
        $progress = Cache::get('sync_progress', [
            'status' => 'idle',
            'percent' => 0,
            'step' => '',
            'details' => '',
            'completed' => true,
        ]);

        // Add live stats
        $progress['stats'] = [
            'leagues' => League::where('is_active', true)->count(),
            'fixtures' => Fixture::count(),
            'upcoming' => Fixture::where('status', 'NS')->count(),
            'predictions' => Prediction::count(),
        ];

        return response()->json($progress);
    }

    /**
     * Helper: Update progress in cache
     */
    protected function updateProgress(string $key, int $percent, string $status, string $step, string $details, array $extra = []): void
    {
        $current = Cache::get($key, []);
        $merged = array_merge($current, [
            'status' => $status,
            'percent' => $percent,
            'step' => $step,
            'details' => $details,
        ], $extra);
        Cache::put($key, $merged, now()->addMinutes(30));
    }
}

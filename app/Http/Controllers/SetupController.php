<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Cache;

class SetupController extends Controller
{
    /**
     * Show setup page
     */
    public function index()
    {
        $checks = [
            'php_version' => version_compare(PHP_VERSION, '8.2.0', '>='),
            'php_version_text' => PHP_VERSION,
            'pdo' => extension_loaded('pdo'),
            'mbstring' => extension_loaded('mbstring'),
            'openssl' => extension_loaded('openssl'),
            'json' => extension_loaded('json'),
            'curl' => extension_loaded('curl'),
            'db_connected' => $this->checkDatabase(),
            'tables_exist' => $this->checkTables(),
            'has_leagues' => $this->checkHasData('leagues'),
            'has_fixtures' => $this->checkHasData('fixtures'),
            'env_api_football' => !empty(config('services.api_football.key')),
            'env_gemini' => !empty(config('services.gemini.keys')),
            'storage_writable' => is_writable(storage_path()),
        ];

        return view('setup.index', compact('checks'));
    }

    /**
     * Run database migration
     */
    public function migrate()
    {
        try {
            Artisan::call('migrate', ['--force' => true]);
            return back()->with('success', '✅ Database migrated successfully!');
        } catch (\Exception $e) {
            return back()->with('error', '❌ Migration failed: ' . $e->getMessage());
        }
    }

    /**
     * Run fresh migration (WARNING: deletes all data)
     */
    public function migrateFresh()
    {
        try {
            Artisan::call('migrate:fresh', ['--force' => true]);
            return back()->with('success', '✅ Database migrated fresh! All tables created.');
        } catch (\Exception $e) {
            return back()->with('error', '❌ Migration failed: ' . $e->getMessage());
        }
    }

    /**
     * Sync leagues
     */
    public function syncLeagues()
    {
        $cacheKey = 'setup_sync_leagues';
        if (Cache::has($cacheKey)) {
            return back()->with('error', '⏳ Tunggu 2 menit sebelum sync leagues lagi.');
        }
        Cache::put($cacheKey, true, now()->addMinutes(2));

        try {
            Artisan::call('football:sync-leagues');
            $output = Artisan::output();
            return back()->with('success', '✅ Leagues synced! ' . trim($output));
        } catch (\Exception $e) {
            Cache::forget($cacheKey);
            return back()->with('error', '❌ Sync leagues failed: ' . $e->getMessage());
        }
    }

    /**
     * Initial sync fixtures
     */
    public function syncFixtures()
    {
        $cacheKey = 'setup_sync_fixtures';
        if (Cache::has($cacheKey)) {
            return back()->with('error', '⏳ Tunggu 5 menit sebelum sync fixtures lagi.');
        }
        Cache::put($cacheKey, true, now()->addMinutes(5));

        try {
            Artisan::call('football:sync-fixtures', [
                '--by-date' => true,
                '--predict' => true,
                '--past' => 1,
                '--days' => 7,
            ]);
            $output = Artisan::output();
            preg_match('/(\d+) predictions/', $output, $matches);
            $count = $matches[1] ?? '?';
            return back()->with('success', "✅ Fixtures synced! {$count} predictions generated.");
        } catch (\Exception $e) {
            Cache::forget($cacheKey);
            return back()->with('error', '❌ Sync fixtures failed: ' . $e->getMessage());
        }
    }

    /**
     * Generate app key
     */
    public function generateKey()
    {
        try {
            Artisan::call('key:generate', ['--force' => true]);
            return back()->with('success', '✅ App key generated!');
        } catch (\Exception $e) {
            return back()->with('error', '❌ Key generate failed: ' . $e->getMessage());
        }
    }

    /**
     * Clear all cache
     */
    public function clearCache()
    {
        try {
            Artisan::call('config:clear');
            Artisan::call('cache:clear');
            Artisan::call('route:clear');
            Artisan::call('view:clear');
            return back()->with('success', '✅ All cache cleared!');
        } catch (\Exception $e) {
            return back()->with('error', '❌ Cache clear failed: ' . $e->getMessage());
        }
    }

    /**
     * Create storage link
     */
    public function storageLink()
    {
        try {
            Artisan::call('storage:link', ['--force' => true]);
            return back()->with('success', '✅ Storage link created!');
        } catch (\Exception $e) {
            return back()->with('error', '❌ Storage link failed: ' . $e->getMessage());
        }
    }

    /**
     * Full auto-setup
     */
    public function autoSetup()
    {
        $results = [];

        try {
            // 1. Migrate
            Artisan::call('migrate', ['--force' => true]);
            $results[] = '✅ Database migrated';

            // 2. Storage link
            try {
                Artisan::call('storage:link', ['--force' => true]);
                $results[] = '✅ Storage link created';
            } catch (\Exception $e) {
                $results[] = '⚠️ Storage link: ' . $e->getMessage();
            }

            // 3. Sync leagues
            Artisan::call('football:sync-leagues');
            $results[] = '✅ Leagues synced';

            // 4. Sync fixtures + predictions
            Artisan::call('football:sync-fixtures', [
                '--by-date' => true,
                '--predict' => true,
                '--past' => 1,
                '--days' => 3,
            ]);
            $results[] = '✅ Fixtures synced with predictions';

            // 5. Clear cache
            Artisan::call('config:clear');
            Artisan::call('cache:clear');
            $results[] = '✅ Cache cleared';

            return back()->with('success', implode("\n", $results));
        } catch (\Exception $e) {
            $results[] = '❌ Error: ' . $e->getMessage();
            return back()->with('error', implode("\n", $results));
        }
    }

    // ===== Helpers =====

    protected function checkDatabase(): bool
    {
        try {
            DB::connection()->getPdo();
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    protected function checkTables(): bool
    {
        try {
            return Schema::hasTable('fixtures') && Schema::hasTable('predictions');
        } catch (\Exception $e) {
            return false;
        }
    }

    protected function checkHasData(string $table): bool
    {
        try {
            return Schema::hasTable($table) && DB::table($table)->count() > 0;
        } catch (\Exception $e) {
            return false;
        }
    }
}

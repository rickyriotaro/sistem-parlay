<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LeagueController;
use App\Http\Controllers\FixtureController;
use App\Http\Controllers\ParlayController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\SyncController;
use App\Http\Controllers\SetupController;

// Dashboard
Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

// Leagues
Route::get('/leagues', [LeagueController::class, 'index'])->name('leagues.index');
Route::get('/leagues/{league}', [LeagueController::class, 'show'])->name('leagues.show');

// Fixtures
Route::get('/fixtures', [FixtureController::class, 'index'])->name('fixtures.index');
Route::get('/fixtures/{fixture}', [FixtureController::class, 'show'])->name('fixtures.show');

// Parlays
Route::get('/parlays', [ParlayController::class, 'index'])->name('parlays.index');
Route::get('/parlays/create', [ParlayController::class, 'create'])->name('parlays.create');
Route::post('/parlays', [ParlayController::class, 'store'])->name('parlays.store');
Route::post('/parlays/recommended', [ParlayController::class, 'storeRecommended'])->name('parlays.store-recommended');
Route::post('/parlays/analyze-risk', [ParlayController::class, 'analyzeRisk'])->name('parlays.analyze-risk');
Route::get('/parlays/{parlay}', [ParlayController::class, 'show'])->name('parlays.show');
Route::delete('/parlays/{parlay}', [ParlayController::class, 'destroy'])->name('parlays.destroy');

// History
Route::get('/history', [HistoryController::class, 'index'])->name('history.index');

// Sync (Manual sync from browser)
Route::get('/sync', [SyncController::class, 'index'])->name('sync.index');
Route::post('/sync/fixtures', [SyncController::class, 'syncFixtures'])->name('sync.fixtures');
Route::post('/sync/standings', [SyncController::class, 'syncStandings'])->name('sync.standings');
Route::post('/sync/all', [SyncController::class, 'syncAll'])->name('sync.all');
Route::get('/sync/progress', [SyncController::class, 'progress'])->name('sync.progress');

// Setup & Installation (web-based installer)
Route::get('/setup', [SetupController::class, 'index'])->name('setup.index');
Route::post('/setup/migrate', [SetupController::class, 'migrate'])->name('setup.migrate');
Route::post('/setup/migrate-fresh', [SetupController::class, 'migrateFresh'])->name('setup.migrate-fresh');
Route::post('/setup/sync-leagues', [SetupController::class, 'syncLeagues'])->name('setup.sync-leagues');
Route::post('/setup/sync-fixtures', [SetupController::class, 'syncFixtures'])->name('setup.sync-fixtures');
Route::post('/setup/generate-key', [SetupController::class, 'generateKey'])->name('setup.generate-key');
Route::post('/setup/clear-cache', [SetupController::class, 'clearCache'])->name('setup.clear-cache');
Route::post('/setup/storage-link', [SetupController::class, 'storageLink'])->name('setup.storage-link');
Route::post('/setup/auto', [SetupController::class, 'autoSetup'])->name('setup.auto');

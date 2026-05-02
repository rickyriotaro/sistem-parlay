@extends('layouts.app')
@section('title', 'Setup & Install')

@section('content')
<div class="page-header">
    <h1>🛠️ Setup & Installation</h1>
    <p>Konfigurasi awal sistem — jalankan step by step atau auto-setup</p>
</div>

<!-- Auto Setup -->
<div class="card" style="margin-bottom: 24px; border-color: rgba(34, 197, 94, 0.3); padding: 24px;">
    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 16px;">
        <div>
            <h2 style="font-size: 20px; font-weight: 700; margin-bottom: 6px;">🚀 Auto Setup (1 Klik)</h2>
            <p style="font-size: 13px; color: var(--text-secondary);">
                Migrate database + sync leagues + sync fixtures + clear cache. Ini akan memakan waktu 1-3 menit.
            </p>
        </div>
        <form action="{{ route('setup.auto') }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-primary" style="font-size: 15px; padding: 12px 28px;">
                <i class="ri-rocket-2-line"></i> Auto Setup Sekarang
            </button>
        </form>
    </div>
</div>

<!-- System Check -->
<div class="section-title">
    <h2>📋 System Requirements</h2>
</div>

<div class="card" style="margin-bottom: 24px;">
    <table style="width: 100%;">
        <tbody>
            <tr style="border-bottom: 1px solid var(--border);">
                <td style="padding: 12px; font-weight: 600;">PHP Version</td>
                <td style="padding: 12px; color: var(--text-secondary);">{{ $checks['php_version_text'] }}</td>
                <td style="padding: 12px; text-align: right;">
                    @if($checks['php_version'])
                        <span style="color: var(--accent);">✅ OK</span>
                    @else
                        <span style="color: var(--red);">❌ Butuh PHP 8.2+</span>
                    @endif
                </td>
            </tr>
            <tr style="border-bottom: 1px solid var(--border);">
                <td style="padding: 12px; font-weight: 600;">PDO Extension</td>
                <td style="padding: 12px; color: var(--text-secondary);">Database driver</td>
                <td style="padding: 12px; text-align: right;">{!! $checks['pdo'] ? '<span style="color: var(--accent);">✅ OK</span>' : '<span style="color: var(--red);">❌</span>' !!}</td>
            </tr>
            <tr style="border-bottom: 1px solid var(--border);">
                <td style="padding: 12px; font-weight: 600;">cURL Extension</td>
                <td style="padding: 12px; color: var(--text-secondary);">Untuk API calls</td>
                <td style="padding: 12px; text-align: right;">{!! $checks['curl'] ? '<span style="color: var(--accent);">✅ OK</span>' : '<span style="color: var(--red);">❌</span>' !!}</td>
            </tr>
            <tr style="border-bottom: 1px solid var(--border);">
                <td style="padding: 12px; font-weight: 600;">Database Connection</td>
                <td style="padding: 12px; color: var(--text-secondary);">MySQL/MariaDB</td>
                <td style="padding: 12px; text-align: right;">{!! $checks['db_connected'] ? '<span style="color: var(--accent);">✅ Connected</span>' : '<span style="color: var(--red);">❌ Check .env</span>' !!}</td>
            </tr>
            <tr style="border-bottom: 1px solid var(--border);">
                <td style="padding: 12px; font-weight: 600;">Tables Created</td>
                <td style="padding: 12px; color: var(--text-secondary);">Database tables</td>
                <td style="padding: 12px; text-align: right;">{!! $checks['tables_exist'] ? '<span style="color: var(--accent);">✅ OK</span>' : '<span style="color: var(--yellow);">⚠️ Run Migrate</span>' !!}</td>
            </tr>
            <tr style="border-bottom: 1px solid var(--border);">
                <td style="padding: 12px; font-weight: 600;">Leagues Data</td>
                <td style="padding: 12px; color: var(--text-secondary);">Data liga football</td>
                <td style="padding: 12px; text-align: right;">{!! $checks['has_leagues'] ? '<span style="color: var(--accent);">✅ Ada</span>' : '<span style="color: var(--yellow);">⚠️ Sync Leagues</span>' !!}</td>
            </tr>
            <tr style="border-bottom: 1px solid var(--border);">
                <td style="padding: 12px; font-weight: 600;">Fixtures Data</td>
                <td style="padding: 12px; color: var(--text-secondary);">Data pertandingan</td>
                <td style="padding: 12px; text-align: right;">{!! $checks['has_fixtures'] ? '<span style="color: var(--accent);">✅ Ada</span>' : '<span style="color: var(--yellow);">⚠️ Sync Fixtures</span>' !!}</td>
            </tr>
            <tr style="border-bottom: 1px solid var(--border);">
                <td style="padding: 12px; font-weight: 600;">API-Football Key</td>
                <td style="padding: 12px; color: var(--text-secondary);">Data source utama</td>
                <td style="padding: 12px; text-align: right;">{!! $checks['env_api_football'] ? '<span style="color: var(--accent);">✅ Configured</span>' : '<span style="color: var(--red);">❌ Set di .env</span>' !!}</td>
            </tr>
            <tr style="border-bottom: 1px solid var(--border);">
                <td style="padding: 12px; font-weight: 600;">Gemini AI Key</td>
                <td style="padding: 12px; color: var(--text-secondary);">AI prediksi (opsional)</td>
                <td style="padding: 12px; text-align: right;">{!! $checks['env_gemini'] ? '<span style="color: var(--accent);">✅ Configured</span>' : '<span style="color: var(--text-muted);">⏭️ Opsional</span>' !!}</td>
            </tr>
            <tr>
                <td style="padding: 12px; font-weight: 600;">Storage Writable</td>
                <td style="padding: 12px; color: var(--text-secondary);">Cache & logs</td>
                <td style="padding: 12px; text-align: right;">{!! $checks['storage_writable'] ? '<span style="color: var(--accent);">✅ Writable</span>' : '<span style="color: var(--red);">❌ chmod 775</span>' !!}</td>
            </tr>
        </tbody>
    </table>
</div>

<!-- Manual Steps -->
<div class="section-title">
    <h2>🔧 Manual Steps</h2>
</div>

<div class="grid-auto" style="margin-bottom: 24px;">
    <!-- Step 1: Migrate -->
    <div class="card">
        <h3 style="font-size: 15px; font-weight: 700; margin-bottom: 8px;">
            <span style="color: var(--accent);">1.</span> Migrate Database
        </h3>
        <p style="font-size: 13px; color: var(--text-secondary); margin-bottom: 12px;">
            Buat tabel database yang diperlukan.
        </p>
        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <form action="{{ route('setup.migrate') }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="ri-database-2-line"></i> Migrate
                </button>
            </form>
            <form action="{{ route('setup.migrate-fresh') }}" method="POST"
                  onsubmit="return confirm('⚠️ HAPUS SEMUA DATA dan buat ulang tabel?');">
                @csrf
                <button type="submit" class="btn btn-sm" style="background: rgba(239,68,68,0.15); color: var(--red); border: 1px solid rgba(239,68,68,0.3);">
                    <i class="ri-delete-bin-line"></i> Fresh Migration
                </button>
            </form>
        </div>
    </div>

    <!-- Step 2: Sync Leagues -->
    <div class="card">
        <h3 style="font-size: 15px; font-weight: 700; margin-bottom: 8px;">
            <span style="color: var(--accent);">2.</span> Sync Leagues
        </h3>
        <p style="font-size: 13px; color: var(--text-secondary); margin-bottom: 12px;">
            Ambil data liga dari API-Football.
        </p>
        <form action="{{ route('setup.sync-leagues') }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-primary btn-sm">
                <i class="ri-trophy-line"></i> Sync Leagues
            </button>
        </form>
    </div>

    <!-- Step 3: Sync Fixtures -->
    <div class="card">
        <h3 style="font-size: 15px; font-weight: 700; margin-bottom: 8px;">
            <span style="color: var(--accent);">3.</span> Sync Fixtures + Prediksi
        </h3>
        <p style="font-size: 13px; color: var(--text-secondary); margin-bottom: 12px;">
            Ambil pertandingan 7 hari ke depan + generate prediksi.
        </p>
        <form action="{{ route('setup.sync-fixtures') }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-primary btn-sm">
                <i class="ri-calendar-line"></i> Sync Fixtures
            </button>
        </form>
    </div>

    <!-- Utilities -->
    <div class="card">
        <h3 style="font-size: 15px; font-weight: 700; margin-bottom: 8px;">
            <span style="color: var(--accent);">⚙️</span> Utilities
        </h3>
        <p style="font-size: 13px; color: var(--text-secondary); margin-bottom: 12px;">
            Tools tambahan.
        </p>
        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <form action="{{ route('setup.clear-cache') }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-secondary btn-sm">
                    <i class="ri-delete-back-2-line"></i> Clear Cache
                </button>
            </form>
            <form action="{{ route('setup.storage-link') }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-secondary btn-sm">
                    <i class="ri-link"></i> Storage Link
                </button>
            </form>
            <form action="{{ route('setup.generate-key') }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-secondary btn-sm">
                    <i class="ri-key-2-line"></i> Generate Key
                </button>
            </form>
        </div>
    </div>
</div>

<!-- Cron Job Guide -->
<div class="section-title">
    <h2>⏰ Setup Cron Job di cPanel</h2>
</div>

<div class="card" style="margin-bottom: 24px;">
    <div style="margin-bottom: 16px;">
        <h3 style="font-size: 15px; font-weight: 700; margin-bottom: 10px;">Langkah-langkah:</h3>
        <ol style="font-size: 13px; color: var(--text-secondary); line-height: 2; padding-left: 20px;">
            <li>Login ke <strong>cPanel</strong></li>
            <li>Cari menu <strong>"Cron Jobs"</strong> (biasanya di bagian Advanced)</li>
            <li>Set interval: <strong>Every Minute (* * * * *)</strong></li>
            <li>Paste command di bawah ini</li>
            <li>Klik <strong>Add New Cron Job</strong></li>
        </ol>
    </div>

    <div style="background: var(--bg-primary); border: 1px solid var(--border); border-radius: var(--radius-xs); padding: 16px; margin-bottom: 12px;">
        <div style="font-size: 11px; color: var(--text-muted); margin-bottom: 6px;">CRON COMMAND (copy ini)</div>
        <code id="cronCommand" style="font-size: 12px; color: var(--accent); word-break: break-all; display: block;">
            cd /home/<strong style="color: var(--yellow);">username</strong>/public_html/<strong style="color: var(--yellow);">sistem-parley</strong> && /usr/local/bin/php artisan schedule:run >> /dev/null 2>&1
        </code>
    </div>
    <p style="font-size: 12px; color: var(--text-muted);">
        <i class="ri-information-line"></i> Ganti <strong>username</strong> dengan cPanel username lu, dan <strong>sistem-parley</strong> dengan nama folder project.
    </p>
</div>
@endsection

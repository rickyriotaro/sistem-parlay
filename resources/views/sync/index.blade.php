@extends('layouts.app')
@section('title', 'Sync Data')

@section('content')
<div class="page-header">
    <h1>🔄 Sync & Update Data</h1>
    <p>Sync data pertandingan, standings, dan prediksi dari API</p>
</div>

<!-- Progress Overlay (hidden by default) -->
<div id="syncOverlay" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.8); z-index: 9999;
     display: none; align-items: center; justify-content: center; backdrop-filter: blur(8px);">
    <div style="background: var(--bg-card); border: 1px solid var(--border); border-radius: var(--radius); padding: 36px 40px; max-width: 500px; width: 90%; text-align: center;">
        <!-- Spinning icon -->
        <div id="syncIcon" style="font-size: 48px; margin-bottom: 16px; animation: spin 2s linear infinite;">🔄</div>

        <h3 id="syncTitle" style="font-size: 18px; font-weight: 800; margin-bottom: 6px;">Syncing...</h3>
        <p id="syncStep" style="font-size: 13px; color: var(--text-secondary); margin-bottom: 16px;">Memulai sync...</p>

        <!-- Progress Bar -->
        <div style="height: 10px; background: rgba(255,255,255,0.06); border-radius: 5px; overflow: hidden; margin-bottom: 12px;">
            <div id="syncBar" style="width: 0%; height: 100%; background: var(--gradient-1); border-radius: 5px; transition: width 0.5s ease;"></div>
        </div>

        <div style="display: flex; justify-content: space-between; font-size: 12px; color: var(--text-muted);">
            <span id="syncPercent">0%</span>
            <span id="syncTimer">00:00</span>
        </div>

        <!-- Details -->
        <div id="syncDetails" style="margin-top: 14px; font-size: 12px; color: var(--text-muted); background: rgba(255,255,255,0.03); padding: 10px; border-radius: var(--radius-xs); text-align: left; max-height: 120px; overflow-y: auto;">
            <div id="syncLog"></div>
        </div>

        <!-- Stats Counter -->
        <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; margin-top: 16px;">
            <div style="background: rgba(34,197,94,0.08); padding: 8px; border-radius: var(--radius-xs);">
                <div style="font-size: 18px; font-weight: 800; color: var(--accent);" id="syncFixCount">0</div>
                <div style="font-size: 10px; color: var(--text-muted);">Fixtures</div>
            </div>
            <div style="font-size: 10px; background: rgba(6,182,212,0.08); padding: 8px; border-radius: var(--radius-xs);">
                <div style="font-size: 18px; font-weight: 800; color: var(--cyan);" id="syncPredCount">0</div>
                <div style="font-size: 10px; color: var(--text-muted);">Prediksi</div>
            </div>
        </div>
    </div>
</div>

<!-- Status Cards -->
<div class="stats-grid" style="margin-bottom: 28px;">
    <div class="stat-card green">
        <div class="stat-icon"><i class="ri-trophy-line"></i></div>
        <div class="stat-value">{{ $stats['leagues'] }}</div>
        <div class="stat-label">Liga Aktif</div>
    </div>
    <div class="stat-card blue">
        <div class="stat-icon"><i class="ri-calendar-line"></i></div>
        <div class="stat-value">{{ $stats['fixtures'] }}</div>
        <div class="stat-label">Total Fixtures</div>
    </div>
    <div class="stat-card orange">
        <div class="stat-icon"><i class="ri-time-line"></i></div>
        <div class="stat-value">{{ $stats['upcoming'] }}</div>
        <div class="stat-label">Upcoming</div>
    </div>
    <div class="stat-card" style="background: linear-gradient(135deg, rgba(168,85,247,0.1), rgba(168,85,247,0.05)); border-color: rgba(168,85,247,0.2);">
        <div class="stat-icon" style="background: rgba(168,85,247,0.15); color: var(--purple);"><i class="ri-brain-line"></i></div>
        <div class="stat-value" style="color: var(--purple);">{{ $stats['predictions'] }}</div>
        <div class="stat-label">Prediksi</div>
    </div>
</div>

<!-- Last Sync -->
<div class="card" style="margin-bottom: 20px; padding: 12px 16px;">
    <div style="display: flex; align-items: center; justify-content: space-between;">
        <span style="font-size: 13px; color: var(--text-muted);">⏱️ Terakhir sync:</span>
        <span style="font-size: 13px; font-weight: 700; color: var(--accent);">{{ $lastSync ?? 'Belum pernah' }}</span>
    </div>
</div>

<!-- Quick Sync Buttons -->
<div class="section-title">
    <h2>⚡ Quick Sync</h2>
</div>

<div class="grid-auto" style="margin-bottom: 28px;">
    <!-- Sync Fixtures -->
    <div class="card">
        <div style="margin-bottom: 16px;">
            <h3 style="font-size: 16px; font-weight: 700; margin-bottom: 6px;">
                <i class="ri-calendar-2-line" style="color: var(--accent);"></i> Sync Pertandingan
            </h3>
            <p style="font-size: 13px; color: var(--text-secondary);">
                Ambil data fixture + generate prediksi AI otomatis
            </p>
        </div>
        <div style="display: flex; flex-wrap: wrap; gap: 8px;">
            <button type="button" onclick="startSync('fixtures', 3)" class="btn btn-primary btn-sm">
                <i class="ri-refresh-line"></i> 3 Hari
            </button>
            <button type="button" onclick="startSync('fixtures', 7)" class="btn btn-primary btn-sm" style="background: var(--gradient-2);">
                <i class="ri-refresh-line"></i> 7 Hari
            </button>
            <button type="button" onclick="startSync('fixtures', 14)" class="btn btn-primary btn-sm" style="background: var(--gradient-3);">
                <i class="ri-refresh-line"></i> 14 Hari
            </button>
        </div>
    </div>

    <!-- Sync Standings -->
    <div class="card">
        <div style="margin-bottom: 16px;">
            <h3 style="font-size: 16px; font-weight: 700; margin-bottom: 6px;">
                <i class="ri-trophy-line" style="color: var(--yellow);"></i> Sync Klasemen
            </h3>
            <p style="font-size: 13px; color: var(--text-secondary);">
                Update klasemen semua liga aktif
            </p>
        </div>
        <button type="button" onclick="startSync('standings', 0)" class="btn btn-secondary">
            <i class="ri-refresh-line"></i> Update Standings
        </button>
    </div>

    <!-- Full Sync -->
    <div class="card" style="border-color: rgba(34, 197, 94, 0.3);">
        <div style="margin-bottom: 16px;">
            <h3 style="font-size: 16px; font-weight: 700; margin-bottom: 6px;">
                <i class="ri-rocket-2-line" style="color: var(--accent);"></i> Full Sync
            </h3>
            <p style="font-size: 13px; color: var(--text-secondary);">
                Fixtures (10 hari) + Standings + Update Parlay
            </p>
        </div>
        <button type="button" onclick="startSync('all', 10)" class="btn btn-primary">
            <i class="ri-rocket-2-line"></i> Full Sync Sekarang
        </button>
    </div>
</div>

<!-- Auto Sync Schedule -->
<div class="section-title">
    <h2>⏰ Jadwal Auto-Sync</h2>
</div>

<div class="card" style="margin-bottom: 28px;">
    <div class="table-wrapper">
        <table>
            <thead>
                <tr><th>Task</th><th>Jadwal</th><th>Penjelasan</th><th>Status</th></tr>
            </thead>
            <tbody>
                <tr>
                    <td><strong>Sync Fixtures</strong></td><td>Setiap 3 jam</td>
                    <td style="color: var(--text-secondary); font-size: 13px;">Fetch fixtures + prediksi 7 hari ke depan</td>
                    <td><span class="status-badge ft">ACTIVE</span></td>
                </tr>
                <tr>
                    <td><strong>Live Update</strong></td><td>Setiap 30 menit</td>
                    <td style="color: var(--text-secondary); font-size: 13px;">Update skor live jam pertandingan</td>
                    <td><span class="status-badge ft">ACTIVE</span></td>
                </tr>
                <tr>
                    <td><strong>Sync Standings</strong></td><td>2x sehari</td>
                    <td style="color: var(--text-secondary); font-size: 13px;">Update klasemen semua liga aktif</td>
                    <td><span class="status-badge ft">ACTIVE</span></td>
                </tr>
                <tr>
                    <td><strong>Sync Leagues</strong></td><td>Senin 05:00</td>
                    <td style="color: var(--text-secondary); font-size: 13px;">Update data liga mingguan</td>
                    <td><span class="status-badge ft">ACTIVE</span></td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

@push('scripts')
<script>
    let syncTimer = null;
    let syncPollInterval = null;
    let syncStartTime = null;

    function startSync(type, days) {
        // Show overlay
        const overlay = document.getElementById('syncOverlay');
        overlay.style.display = 'flex';
        syncStartTime = Date.now();

        // Reset UI
        document.getElementById('syncBar').style.width = '0%';
        document.getElementById('syncPercent').textContent = '0%';
        document.getElementById('syncTitle').textContent = 'Syncing...';
        document.getElementById('syncStep').textContent = 'Memulai sync...';
        document.getElementById('syncIcon').textContent = '🔄';
        document.getElementById('syncIcon').style.animation = 'spin 2s linear infinite';
        document.getElementById('syncFixCount').textContent = '0';
        document.getElementById('syncPredCount').textContent = '0';
        document.getElementById('syncLog').innerHTML = '<div>🕐 Mulai sync ' + type + '...</div>';

        // Start timer
        syncTimer = setInterval(updateTimer, 1000);

        // Determine route & data
        let url, formData = new FormData();
        formData.append('_token', document.querySelector('meta[name="csrf-token"]').content);

        if (type === 'fixtures') {
            url = '{{ route("sync.fixtures") }}';
            formData.append('days', days);
            formData.append('type', 'fixtures');
        } else if (type === 'standings') {
            url = '{{ route("sync.standings") }}';
            formData.append('type', 'standings');
        } else {
            url = '{{ route("sync.all") }}';
            formData.append('days', 10);
            formData.append('type', 'all');
        }

        // Start polling progress
        syncPollInterval = setInterval(pollProgress, 1500);

        // Fire request
        fetch(url, {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
        }).then(r => r.json()).then(data => {
            // Request done — do final poll
            setTimeout(pollProgress, 500);
        }).catch(err => {
            addLog('❌ Error: ' + err.message);
            finishSync(false);
        });
    }

    function pollProgress() {
        fetch('{{ route("sync.progress") }}')
            .then(r => r.json())
            .then(data => {
                // Update progress bar
                document.getElementById('syncBar').style.width = data.percent + '%';
                document.getElementById('syncPercent').textContent = data.percent + '%';
                document.getElementById('syncStep').textContent = data.step || '';

                // Update counters
                if (data.fixtures_synced) document.getElementById('syncFixCount').textContent = data.fixtures_synced;
                if (data.predictions_generated) document.getElementById('syncPredCount').textContent = data.predictions_generated;

                // Add log entry
                if (data.step && data.details) {
                    addLog('📌 ' + data.step + (data.details ? ' — ' + data.details : ''));
                }

                // Check if completed
                if (data.completed) {
                    finishSync(data.status !== 'error');
                }
            })
            .catch(() => {});
    }

    function finishSync(success) {
        clearInterval(syncPollInterval);
        clearInterval(syncTimer);

        if (success) {
            document.getElementById('syncIcon').textContent = '✅';
            document.getElementById('syncIcon').style.animation = 'none';
            document.getElementById('syncTitle').textContent = 'Sync Selesai!';
            document.getElementById('syncBar').style.width = '100%';
            document.getElementById('syncPercent').textContent = '100%';
            addLog('✅ Sync selesai!');
        } else {
            document.getElementById('syncIcon').textContent = '❌';
            document.getElementById('syncIcon').style.animation = 'none';
            document.getElementById('syncTitle').textContent = 'Sync Gagal';
        }

        // Auto close after 3s
        setTimeout(() => {
            document.getElementById('syncOverlay').style.display = 'none';
            location.reload();
        }, 3000);
    }

    function updateTimer() {
        const elapsed = Math.floor((Date.now() - syncStartTime) / 1000);
        const min = String(Math.floor(elapsed / 60)).padStart(2, '0');
        const sec = String(elapsed % 60).padStart(2, '0');
        document.getElementById('syncTimer').textContent = min + ':' + sec;
    }

    function addLog(msg) {
        const log = document.getElementById('syncLog');
        // Prevent dupes
        const entries = log.querySelectorAll('div');
        if (entries.length > 0 && entries[entries.length - 1].textContent === msg) return;

        const div = document.createElement('div');
        div.textContent = msg;
        div.style.marginBottom = '3px';
        log.appendChild(div);
        log.scrollTop = log.scrollHeight;
    }
</script>

<style>
    @keyframes spin {
        from { transform: rotate(0deg); }
        to { transform: rotate(360deg); }
    }
</style>
@endpush
@endsection

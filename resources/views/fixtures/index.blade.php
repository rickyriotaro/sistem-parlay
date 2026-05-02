@extends('layouts.app')
@section('title', 'Pertandingan')

@section('content')
<div class="page-header" style="display: flex; align-items: flex-start; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
    <div>
        <h1>📅 Jadwal Pertandingan</h1>
        <p>Browse dan filter pertandingan dengan smart filtering</p>
    </div>
    <div style="position: relative; min-width: 280px;">
        <i class="ri-search-line" style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--text-muted); font-size: 16px;"></i>
        <input type="text" id="fixtureSearch" placeholder="Cari tim atau liga... (tekan /)"
               class="form-input" style="padding-left: 40px; background: var(--bg-card); border-color: var(--border);"
               oninput="applyAllFilters()">
    </div>
</div>

<!-- Smart Filter Bar -->
<div class="card" style="margin-bottom: 16px; padding: 12px 16px;">
    <div style="display: flex; flex-wrap: wrap; gap: 8px; align-items: center;">
        <span style="font-size: 12px; color: var(--text-muted); margin-right: 4px;">🔍 Filter:</span>

        <!-- Confidence Grade -->
        <select id="filterGrade" class="form-select" style="min-width: 130px; height: 36px; font-size: 12px;" onchange="applyAllFilters()">
            <option value="">Semua Grade</option>
            <option value="s">🏆 Grade S (85+)</option>
            <option value="a">🔥 Grade A (70-84)</option>
            <option value="b">⚖️ Grade B (55-69)</option>
            <option value="c">⚠️ Grade C (40-54)</option>
            <option value="d">📉 Grade D (<40)</option>
        </select>

        <!-- Risk Level -->
        <select id="filterRisk" class="form-select" style="min-width: 120px; height: 36px; font-size: 12px;" onchange="applyAllFilters()">
            <option value="">Semua Risk</option>
            <option value="low">🟢 Low Risk</option>
            <option value="medium">🟡 Medium Risk</option>
            <option value="high">🔴 High Risk</option>
        </select>

        <!-- Sort -->
        <select id="sortFixtures" class="form-select" style="min-width: 140px; height: 36px; font-size: 12px;" onchange="sortFixtures()">
            <option value="time">⏰ Waktu</option>
            <option value="confidence">🎯 Confidence ↓</option>
            <option value="xg">⚽ Total xG ↓</option>
        </select>

        <!-- Quick Filter Buttons -->
        <div style="display: flex; gap: 4px; margin-left: auto;">
            <button type="button" onclick="quickFilter('hot')" class="btn btn-secondary btn-sm" style="font-size: 11px; padding: 4px 10px;" id="btnHot">
                🔥 Hot Picks
            </button>
            <button type="button" onclick="quickFilter('safe')" class="btn btn-secondary btn-sm" style="font-size: 11px; padding: 4px 10px;" id="btnSafe">
                🛡️ Safe
            </button>
            <button type="button" onclick="quickFilter('goals')" class="btn btn-secondary btn-sm" style="font-size: 11px; padding: 4px 10px;" id="btnGoals">
                ⚽ Goals
            </button>
            <button type="button" onclick="quickFilter('clear')" class="btn btn-secondary btn-sm" style="font-size: 11px; padding: 4px 10px;">
                ✕ Clear
            </button>
        </div>
    </div>
    <div style="margin-top: 8px; display: flex; justify-content: space-between; align-items: center;">
        <div style="font-size: 12px; color: var(--text-muted);">
            <span id="visibleCount">0</span> pertandingan ditemukan
        </div>
        <div id="activeFilterLabel" style="font-size: 11px; color: var(--accent); display: none;"></div>
    </div>
</div>

<!-- Date Selector -->
<div class="date-selector">
    @foreach($dates as $d)
        <a href="{{ route('fixtures.index', ['date' => $d['date']]) }}"
           class="date-item {{ $d['active'] ? 'active' : '' }} {{ $d['is_today'] ? 'today' : '' }}">
            {{ $d['is_today'] ? '📌 Hari Ini' : $d['label'] }}
        </a>
    @endforeach
</div>

@if($fixtures->count() > 0)
    @foreach($fixtures as $leagueName => $leagueFixtures)
        <div class="league-group" data-league="{{ strtolower($leagueName) }}">
            <div class="section-title" style="margin-top: 20px;">
                <h2>{{ $leagueName }}</h2>
                <span class="league-match-count" style="font-size: 13px; color: var(--text-muted);">{{ $leagueFixtures->count() }} match</span>
            </div>
            <div class="grid-auto" style="margin-bottom: 12px;">
                @foreach($leagueFixtures as $fixture)
                    @php
                        $pred = $fixture->prediction;
                        $grade = $pred ? strtolower($pred->confidence_grade) : '';
                        $risk = $pred ? $pred->risk_level : '';
                        $confScore = $pred ? ($pred->confidence_score ?? 0) : 0;
                        $totalXg = ($pred->xg_home ?? 0) + ($pred->xg_away ?? 0);
                        $timestamp = $fixture->match_date ? $fixture->match_date->timestamp : 0;
                    @endphp
                    <div data-grade="{{ $grade }}" data-risk="{{ $risk }}" data-conf="{{ $confScore }}"
                         data-xg="{{ number_format($totalXg, 2) }}" data-time="{{ $timestamp }}">
                        @include('components.match-card', ['fixture' => $fixture])
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach

    <div id="noResults" style="display: none;">
        <div class="card">
            <div class="empty-state">
                <i class="ri-search-line"></i>
                <h3>Tidak ditemukan</h3>
                <p>Coba ubah filter atau kata kunci</p>
            </div>
        </div>
    </div>
@else
    <div class="card">
        <div class="empty-state">
            <i class="ri-calendar-line"></i>
            <h3>Tidak ada pertandingan tanggal ini</h3>
            <p style="margin-bottom: 12px;">Data belum tersedia. Sync data terlebih dahulu.</p>
            <form action="{{ route('sync.fixtures') }}" method="POST">
                @csrf
                <input type="hidden" name="days" value="7">
                <button type="submit" class="btn btn-primary">
                    <i class="ri-refresh-line"></i> Sync Data Sekarang
                </button>
            </form>
        </div>
    </div>
@endif

@push('scripts')
<script>
    let activeQuickFilter = null;

    function applyAllFilters() {
        const search = document.getElementById('fixtureSearch').value.toLowerCase().trim();
        const grade = document.getElementById('filterGrade').value;
        const risk = document.getElementById('filterRisk').value;
        let totalVisible = 0;

        document.querySelectorAll('.league-group').forEach(group => {
            const leagueName = group.dataset.league;
            const wrappers = group.querySelectorAll('[data-grade]');
            let visibleInGroup = 0;

            wrappers.forEach(wrap => {
                const card = wrap.querySelector('.match-card');
                if (!card) return;

                const text = card.textContent.toLowerCase();
                const wGrade = wrap.dataset.grade;
                const wRisk = wrap.dataset.risk;
                const wConf = parseInt(wrap.dataset.conf) || 0;
                const wXg = parseFloat(wrap.dataset.xg) || 0;

                let show = true;

                // Search filter
                if (search && !text.includes(search) && !leagueName.includes(search)) show = false;

                // Grade filter
                if (grade && wGrade !== grade) show = false;

                // Risk filter
                if (risk && wRisk !== risk) show = false;

                // Quick filters
                if (activeQuickFilter === 'hot' && wConf < 70) show = false;
                if (activeQuickFilter === 'safe' && (wRisk === 'high' || wConf < 60)) show = false;
                if (activeQuickFilter === 'goals' && wXg < 2.3) show = false;

                wrap.style.display = show ? '' : 'none';
                if (show) visibleInGroup++;
            });

            group.style.display = visibleInGroup > 0 ? '' : 'none';

            const countEl = group.querySelector('.league-match-count');
            if (countEl) countEl.textContent = visibleInGroup + ' match';

            totalVisible += visibleInGroup;
        });

        document.getElementById('visibleCount').textContent = totalVisible;

        const noResults = document.getElementById('noResults');
        if (noResults) noResults.style.display = totalVisible === 0 ? '' : 'none';
    }

    function quickFilter(type) {
        // Toggle quick filter
        if (type === 'clear' || activeQuickFilter === type) {
            activeQuickFilter = null;
            document.querySelectorAll('[id^="btn"]').forEach(b => {
                b.style.background = '';
                b.style.borderColor = '';
                b.style.color = '';
            });
            document.getElementById('activeFilterLabel').style.display = 'none';
        } else {
            activeQuickFilter = type;
            document.querySelectorAll('[id^="btn"]').forEach(b => {
                b.style.background = '';
                b.style.borderColor = '';
                b.style.color = '';
            });
            const btn = document.getElementById('btn' + type.charAt(0).toUpperCase() + type.slice(1));
            if (btn) {
                btn.style.background = 'rgba(34,197,94,0.15)';
                btn.style.borderColor = 'var(--accent)';
                btn.style.color = 'var(--accent)';
            }
            const labels = { hot: '🔥 Showing: High confidence picks (70+)', safe: '🛡️ Showing: Safe picks (low risk, 60+)', goals: '⚽ Showing: High goals expected (xG > 2.3)' };
            const label = document.getElementById('activeFilterLabel');
            label.textContent = labels[type] || '';
            label.style.display = 'block';
        }
        applyAllFilters();
    }

    function sortFixtures() {
        const sortBy = document.getElementById('sortFixtures').value;
        document.querySelectorAll('.league-group').forEach(group => {
            const grid = group.querySelector('.grid-auto');
            if (!grid) return;
            const items = Array.from(grid.querySelectorAll('[data-grade]'));

            items.sort((a, b) => {
                if (sortBy === 'confidence') return (parseInt(b.dataset.conf) || 0) - (parseInt(a.dataset.conf) || 0);
                if (sortBy === 'xg') return (parseFloat(b.dataset.xg) || 0) - (parseFloat(a.dataset.xg) || 0);
                return (parseInt(a.dataset.time) || 0) - (parseInt(b.dataset.time) || 0);
            });

            items.forEach(item => grid.appendChild(item));
        });
    }

    // Auto-focus search with keyboard shortcut
    document.addEventListener('keydown', e => {
        if (e.key === '/' && document.activeElement.tagName !== 'INPUT') {
            e.preventDefault();
            document.getElementById('fixtureSearch').focus();
        }
    });

    // Init count
    applyAllFilters();
</script>
@endpush
@endsection

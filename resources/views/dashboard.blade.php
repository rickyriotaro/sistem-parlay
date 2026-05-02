@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<!-- Premium Hero Section -->
<div class="card slide-up" style="margin-bottom: 28px; padding: 0; overflow: hidden; border: 1px solid rgba(34,197,94,0.15); position: relative;">
    <div style="background: linear-gradient(135deg, rgba(34,197,94,0.08) 0%, rgba(59,130,246,0.06) 50%, rgba(168,85,247,0.06) 100%);
         padding: 32px; position: relative; overflow: hidden;">
        <!-- Decorative circles -->
        <div style="position: absolute; top: -40px; right: -40px; width: 200px; height: 200px; border-radius: 50%; background: rgba(34,197,94,0.06);"></div>
        <div style="position: absolute; bottom: -30px; left: -30px; width: 150px; height: 150px; border-radius: 50%; background: rgba(59,130,246,0.04);"></div>

        <div style="display: flex; align-items: flex-start; justify-content: space-between; flex-wrap: wrap; gap: 24px; position: relative; z-index: 1;">
            <div>
                <div style="font-size: 11px; text-transform: uppercase; letter-spacing: 2px; color: var(--accent); font-weight: 700; margin-bottom: 6px;">
                    ⚡ PREDICTION ENGINE v2.0
                </div>
                <h1 style="font-size: 28px; font-weight: 900; margin-bottom: 8px; background: linear-gradient(135deg, var(--accent), var(--accent-2)); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">
                    Sistem Prediksi Parley
                </h1>
                <p style="color: var(--text-secondary); font-size: 14px; max-width: 500px; line-height: 1.6;">
                    Analisis pertandingan dengan 7 faktor: Poisson, ELO, Form, H2H, Home/Away, API-Football & Gemini AI
                </p>
            </div>
            <div style="display: flex; gap: 10px;">
                <a href="{{ route('fixtures.index') }}" class="btn btn-secondary btn-sm"><i class="ri-calendar-line"></i> Jadwal</a>
                <a href="{{ route('parlays.create') }}" class="btn btn-primary btn-sm"><i class="ri-add-circle-line"></i> Buat Parlay</a>
            </div>
        </div>
    </div>
</div>

<!-- Stats Grid Premium -->
<div class="stats-grid" style="margin-bottom: 28px;">
    <div class="stat-card green">
        <div class="stat-icon"><i class="ri-focus-2-line"></i></div>
        <div class="stat-value">{{ $winRate }}%</div>
        <div class="stat-label">Win Rate Prediksi</div>
        <div style="font-size: 11px; color: var(--text-muted); margin-top: 4px;">{{ $correctPredictions }}/{{ $totalPredictions }} benar</div>
    </div>
    <div class="stat-card blue">
        <div class="stat-icon"><i class="ri-brain-line"></i></div>
        <div class="stat-value">{{ round($avgConfidence) }}</div>
        <div class="stat-label">Avg Confidence</div>
        <div style="font-size: 11px; color: var(--text-muted); margin-top: 4px;">/100 score</div>
    </div>
    <div class="stat-card orange">
        <div class="stat-icon"><i class="ri-calendar-line"></i></div>
        <div class="stat-value">{{ $todayFixtures->count() }}</div>
        <div class="stat-label">Match Hari Ini</div>
        <div style="font-size: 11px; color: var(--text-muted); margin-top: 4px;">{{ $upcomingFixtures->count() }} upcoming</div>
    </div>
    <div class="stat-card" style="background: linear-gradient(135deg, rgba(168,85,247,0.1), rgba(168,85,247,0.05)); border-color: rgba(168,85,247,0.2);">
        <div class="stat-icon" style="background: rgba(168,85,247,0.15); color: var(--purple);"><i class="ri-trophy-line"></i></div>
        <div class="stat-value" style="color: var(--purple);">{{ $parlayWinRate }}%</div>
        <div class="stat-label">Parlay Win Rate</div>
        <div style="font-size: 11px; color: var(--text-muted); margin-top: 4px;">{{ $wonParlays }}/{{ $totalParlays }} parlays</div>
    </div>
</div>

<!-- Pick of the Day + Confidence Distribution -->
<div class="grid-2" style="margin-bottom: 28px;">
    <!-- Pick of the Day -->
    <div class="card slide-up" style="border: 1px solid rgba(34,197,94,0.2); position: relative; overflow: hidden;">
        <div style="position: absolute; top: 0; left: 0; right: 0; height: 3px; background: var(--gradient-1);"></div>
        <div class="card-header" style="margin-top: 4px;">
            <span class="card-title">🏆 Pick of the Day</span>
            @if($pickOfDay)
                <span style="font-size: 24px; font-weight: 900; color: {{ $pickOfDay->confidence_color }};">
                    {{ $pickOfDay->confidence_grade }}
                </span>
            @endif
        </div>

        @if($pickOfDay && $pickOfDay->fixture)
            @php $pf = $pickOfDay->fixture; @endphp
            <div style="text-align: center; margin-bottom: 16px;">
                <div style="display: flex; align-items: center; justify-content: center; gap: 20px; margin-bottom: 12px;">
                    <div style="text-align: center;">
                        @if($pf->homeTeam && $pf->homeTeam->logo)
                            <img src="{{ $pf->homeTeam->logo }}" style="width:40px;height:40px;margin-bottom:6px;" loading="lazy">
                        @endif
                        <div style="font-size: 14px; font-weight: 700;">{{ $pf->homeTeam->name ?? 'TBD' }}</div>
                    </div>
                    <div>
                        <div style="font-size: 22px; font-weight: 900; color: var(--accent);">VS</div>
                        <div style="font-size: 11px; color: var(--text-muted);">{{ $pf->match_date?->format('d/m H:i') }}</div>
                    </div>
                    <div style="text-align: center;">
                        @if($pf->awayTeam && $pf->awayTeam->logo)
                            <img src="{{ $pf->awayTeam->logo }}" style="width:40px;height:40px;margin-bottom:6px;" loading="lazy">
                        @endif
                        <div style="font-size: 14px; font-weight: 700;">{{ $pf->awayTeam->name ?? 'TBD' }}</div>
                    </div>
                </div>
                <div style="font-size: 12px; color: var(--text-muted); margin-bottom: 10px;">{{ $pf->league->name ?? '' }}</div>
            </div>

            <!-- Prediction badges -->
            <div style="display: flex; gap: 8px; justify-content: center; flex-wrap: wrap; margin-bottom: 14px;">
                @php
                    $outcomeLabel = match($pickOfDay->predicted_outcome) {
                        'HOME' => $pf->homeTeam->name . ' Win',
                        'AWAY' => $pf->awayTeam->name . ' Win',
                        'DRAW' => 'Draw',
                        default => '-'
                    };
                @endphp
                <span class="pred-badge {{ strtolower($pickOfDay->predicted_outcome ?? '') }}" style="font-size: 13px; padding: 4px 12px;">
                    🎯 {{ $outcomeLabel }}
                </span>
                <span style="font-size: 12px; padding: 4px 10px; background: rgba(6,182,212,0.1); color: var(--cyan); border-radius: 6px;">
                    xG {{ number_format($pickOfDay->xg_home ?? 0, 1) }}-{{ number_format($pickOfDay->xg_away ?? 0, 1) }}
                </span>
                <span style="font-size: 12px; padding: 4px 10px; background: rgba(168,85,247,0.1); color: var(--purple); border-radius: 6px;">
                    Score {{ $pickOfDay->predicted_score }}
                </span>
            </div>

            <!-- Confidence meter -->
            <div style="background: rgba(255,255,255,0.03); border-radius: var(--radius-sm); padding: 12px;">
                <div style="display: flex; justify-content: space-between; font-size: 12px; color: var(--text-muted); margin-bottom: 6px;">
                    <span>AI Confidence</span>
                    <span style="font-weight: 700; color: {{ $pickOfDay->confidence_color }};">{{ $pickOfDay->confidence_score }}/100</span>
                </div>
                <div style="height: 8px; background: rgba(255,255,255,0.06); border-radius: 4px; overflow: hidden;">
                    <div style="width: {{ $pickOfDay->confidence_score }}%; height: 100%; background: {{ $pickOfDay->confidence_color }}; border-radius: 4px; transition: width 1.5s ease;"></div>
                </div>
            </div>

            <a href="{{ route('fixtures.show', $pf) }}" class="btn btn-primary btn-sm" style="width: 100%; justify-content: center; margin-top: 14px;">
                <i class="ri-eye-line"></i> Lihat Detail Analisis
            </a>
        @else
            <div class="empty-state" style="padding: 30px 0;">
                <i class="ri-star-line"></i>
                <p>Belum ada pick of the day</p>
            </div>
        @endif
    </div>

    <!-- Confidence Distribution + Top Picks -->
    <div class="card slide-up">
        <div class="card-header">
            <span class="card-title">📊 Confidence Distribution</span>
        </div>

        <!-- Grade distribution bars -->
        <div style="margin-bottom: 20px;">
            @foreach([
                ['S', $confDistribution['s'], '#22c55e', 'Elite picks'],
                ['A', $confDistribution['a'], '#10b981', 'Strong picks'],
                ['B', $confDistribution['b'], '#f59e0b', 'Moderate picks'],
                ['C', $confDistribution['c'], '#f97316', 'Risky picks'],
                ['D', $confDistribution['d'], '#ef4444', 'High risk'],
            ] as [$grade, $count, $color, $label])
                @php $totalConf = max(1, array_sum($confDistribution)); $pct = round($count / $totalConf * 100); @endphp
                <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 6px;">
                    <span style="width: 20px; height: 20px; display: flex; align-items: center; justify-content: center;
                         font-size: 11px; font-weight: 800; color: {{ $color }}; background: {{ $color }}15; border-radius: 4px; border: 1px solid {{ $color }}30;">{{ $grade }}</span>
                    <div style="flex: 1; height: 8px; background: rgba(255,255,255,0.06); border-radius: 4px; overflow: hidden;">
                        <div style="width: {{ $pct }}%; height: 100%; background: {{ $color }}; border-radius: 4px; transition: width 1s ease;"></div>
                    </div>
                    <span style="font-size: 11px; color: var(--text-muted); width: 55px; text-align: right;">{{ $count }} ({{ $pct }}%)</span>
                </div>
            @endforeach
        </div>

        <!-- Top 5 Picks Quick List -->
        <div style="font-size: 12px; font-weight: 700; color: var(--text-primary); margin-bottom: 8px;">🔥 Top 5 Highest Confidence</div>
        @foreach($topPicks as $tp)
            <a href="{{ route('fixtures.show', $tp->fixture) }}" style="display: flex; align-items: center; justify-content: space-between; padding: 8px; margin-bottom: 4px;
               background: rgba(255,255,255,0.02); border-radius: var(--radius-xs); text-decoration: none; color: inherit; transition: background 0.2s;"
               onmouseover="this.style.background='rgba(255,255,255,0.06)'" onmouseout="this.style.background='rgba(255,255,255,0.02)'">
                <div style="display: flex; align-items: center; gap: 8px;">
                    <span style="width: 22px; height: 22px; display: flex; align-items: center; justify-content: center;
                         font-size: 10px; font-weight: 800; color: {{ $tp->confidence_color }}; background: {{ $tp->confidence_color }}20;
                         border-radius: 4px;">{{ $tp->confidence_grade }}</span>
                    <div>
                        <div style="font-size: 12px; font-weight: 600;">
                            {{ Str::limit($tp->fixture->homeTeam->name ?? '', 12) }} vs {{ Str::limit($tp->fixture->awayTeam->name ?? '', 12) }}
                        </div>
                        <div style="font-size: 10px; color: var(--text-muted);">{{ $tp->fixture->league->name ?? '' }}</div>
                    </div>
                </div>
                <div style="text-align: right;">
                    <div style="font-size: 13px; font-weight: 800; color: {{ $tp->confidence_color }};">{{ $tp->confidence_score }}</div>
                    <div style="font-size: 10px; color: var(--text-muted);">score</div>
                </div>
            </a>
        @endforeach
    </div>
</div>

<!-- Recommendations -->
@if(!empty($recommendations))
<div class="section-title">
    <h2>🎯 Rekomendasi Parlay Hari Ini</h2>
    <a href="{{ route('parlays.create') }}">Lihat Semua →</a>
</div>
<div class="grid-auto" style="margin-bottom: 28px;">
    @foreach($recommendations as $key => $rec)
        <div class="rec-card">
            <div class="rec-header">
                <span class="rec-title">{{ $rec['name'] }}</span>
                <span class="pred-badge {{ $rec['combined_prob'] >= 25 ? 'green' : ($rec['combined_prob'] >= 10 ? 'yellow' : 'red') }}">
                    {{ number_format($rec['combined_prob'], 1) }}%
                </span>
            </div>
            <p class="rec-desc">{{ $rec['description'] }}</p>

            @foreach($rec['picks'] as $pick)
                <div class="rec-pick">
                    <div>
                        <div style="font-size: 13px; font-weight: 600;">{{ $pick['match'] }}</div>
                        <div style="font-size: 11px; color: var(--text-muted);">{{ $pick['date'] }} • {{ $pick['league'] ?? '' }}</div>
                    </div>
                    <div style="text-align: right;">
                        <span class="pred-badge home">{{ $pick['bet_label'] }}</span>
                        <div style="font-size: 11px; color: var(--text-secondary); margin-top: 4px;">
                            {{ $pick['probability'] }}% • {{ $pick['odds'] }}
                        </div>
                    </div>
                </div>
            @endforeach

            <form action="{{ route('parlays.store-recommended') }}" method="POST" style="margin-top: 14px;">
                @csrf
                <input type="hidden" name="type" value="{{ $key }}">
                <button type="submit" class="btn btn-primary btn-sm" style="width: 100%; justify-content: center;">
                    <i class="ri-add-line"></i> Pasang Parlay Ini
                </button>
            </form>
        </div>
    @endforeach
</div>
@endif

<!-- Today's Matches -->
<div class="section-title">
    <h2>⚽ Pertandingan Hari Ini</h2>
    <a href="{{ route('fixtures.index') }}">Semua Jadwal →</a>
</div>

@if($todayFixtures->count() > 0)
    <div class="grid-auto" style="margin-bottom: 28px;">
        @foreach($todayFixtures as $fixture)
            @include('components.match-card', ['fixture' => $fixture])
        @endforeach
    </div>
@else
    <div class="card" style="margin-bottom: 28px;">
        <div class="empty-state">
            <i class="ri-calendar-line"></i>
            <h3>Tidak ada pertandingan hari ini</h3>
            <p style="margin-bottom: 12px;">Sync data untuk mendapatkan jadwal terbaru</p>
            <a href="{{ route('sync.index') }}" class="btn btn-primary btn-sm"><i class="ri-refresh-line"></i> Sync Data</a>
        </div>
    </div>
@endif

<!-- Upcoming -->
@if($upcomingFixtures->count() > 0)
<div class="section-title" style="margin-top: 8px;">
    <h2>📅 Pertandingan Mendatang</h2>
</div>
<div class="grid-auto" style="margin-bottom: 28px;">
    @foreach($upcomingFixtures->take(12) as $fixture)
        @include('components.match-card', ['fixture' => $fixture])
    @endforeach
</div>
@endif

<!-- Recent Results -->
@if($recentResults->count() > 0)
<div class="section-title" style="margin-top: 8px;">
    <h2>📊 Hasil Terbaru</h2>
</div>
<div class="grid-auto">
    @foreach($recentResults as $fixture)
        @include('components.match-card', ['fixture' => $fixture])
    @endforeach
</div>
@endif

@push('scripts')
<script>
    function filterDashboard(query) {
        const q = query.toLowerCase().trim();
        document.querySelectorAll('.match-card').forEach(card => {
            const text = card.textContent.toLowerCase();
            card.style.display = (q === '' || text.includes(q)) ? '' : 'none';
        });
        document.querySelectorAll('.section-title').forEach(title => {
            const nextGrid = title.nextElementSibling;
            if (nextGrid && nextGrid.classList.contains('grid-auto')) {
                const visibleCards = nextGrid.querySelectorAll('.match-card:not([style*="display: none"])');
                title.style.display = (q === '' || visibleCards.length > 0) ? '' : 'none';
                nextGrid.style.display = (q === '' || visibleCards.length > 0) ? '' : 'none';
            }
        });
    }
</script>
@endpush
@endsection

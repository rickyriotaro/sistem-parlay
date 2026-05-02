@extends('layouts.app')
@section('title', 'AI Performance Stats')

@section('content')
<div class="page-header">
    <h1>📊 AI Performance Stats</h1>
    <p>Track record dan akurasi mesin prediksi</p>
</div>

<!-- Overall Performance Card -->
<div class="card slide-up" style="margin-bottom: 28px; position: relative; overflow: hidden;">
    <div style="position: absolute; top: 0; left: 0; right: 0; height: 3px; background: linear-gradient(90deg, var(--accent), var(--cyan), var(--purple));"></div>
    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 20px; padding-top: 6px;">
        <div>
            <div style="font-size: 11px; text-transform: uppercase; letter-spacing: 1.5px; color: var(--accent); font-weight: 700; margin-bottom: 4px;">AI PREDICTION ENGINE</div>
            <div style="font-size: 48px; font-weight: 900; line-height: 1;
                 background: linear-gradient(135deg, {{ $winRate >= 60 ? 'var(--accent), var(--cyan)' : ($winRate >= 40 ? 'var(--yellow), var(--orange)' : 'var(--red), var(--orange)') }});
                 -webkit-background-clip: text; -webkit-text-fill-color: transparent;">
                {{ $winRate }}%
            </div>
            <div style="font-size: 13px; color: var(--text-muted); margin-top: 4px;">
                {{ $correctPredictions }} benar dari {{ $totalPredictions }} prediksi
            </div>
        </div>
        <!-- Mini Trend Chart -->
        <div style="display: flex; align-items: flex-end; gap: 4px; height: 60px;">
            @foreach($weeklyTrend as $w)
                @php $h = max(8, $w['rate'] * 0.6); @endphp
                <div style="display: flex; flex-direction: column; align-items: center; gap: 2px;">
                    <div style="width: 24px; height: {{ $h }}px;
                         background: {{ $w['rate'] >= 60 ? 'var(--accent)' : ($w['rate'] >= 40 ? 'var(--yellow)' : ($w['total'] > 0 ? 'var(--red)' : 'rgba(255,255,255,0.06)')) }};
                         border-radius: 3px 3px 0 0; opacity: {{ $w['total'] > 0 ? '1' : '0.3' }};"
                         title="{{ $w['week'] }}: {{ $w['rate'] }}% ({{ $w['correct'] }}/{{ $w['total'] }})"></div>
                    <span style="font-size: 9px; color: var(--text-muted);">{{ $w['week'] }}</span>
                </div>
            @endforeach
        </div>
    </div>
</div>

<!-- Stats Grid -->
<div class="stats-grid" style="margin-bottom: 28px;">
    <div class="stat-card green">
        <div class="stat-icon"><i class="ri-check-double-line"></i></div>
        <div class="stat-value">{{ $correctPredictions }}</div>
        <div class="stat-label">Prediksi Benar</div>
    </div>
    <div class="stat-card red">
        <div class="stat-icon"><i class="ri-close-line"></i></div>
        <div class="stat-value">{{ $totalPredictions - $correctPredictions }}</div>
        <div class="stat-label">Prediksi Salah</div>
    </div>
    <div class="stat-card blue">
        <div class="stat-icon"><i class="ri-stack-line"></i></div>
        <div class="stat-value">{{ $parlayStats['total'] }}</div>
        <div class="stat-label">Total Parlay</div>
        <div style="font-size: 11px; color: var(--text-muted); margin-top: 4px;">
            {{ $parlayStats['won'] }}W / {{ $parlayStats['lost'] }}L / {{ $parlayStats['pending'] }}P
        </div>
    </div>
    <div class="stat-card" style="background: linear-gradient(135deg, rgba(168,85,247,0.1), rgba(168,85,247,0.05)); border-color: rgba(168,85,247,0.2);">
        <div class="stat-icon" style="background: rgba(168,85,247,0.15); color: var(--purple);"><i class="ri-trophy-line"></i></div>
        <div class="stat-value" style="color: var(--purple);">{{ $parlayStats['win_rate'] }}%</div>
        <div class="stat-label">Parlay Win Rate</div>
    </div>
</div>

<div class="grid-2" style="margin-bottom: 28px;">
    <!-- Accuracy by Confidence Grade -->
    <div class="card slide-up">
        <div class="card-header">
            <span class="card-title">🎯 Akurasi per Confidence Grade</span>
        </div>
        @foreach($statsByGrade as $grade => $stats)
            @php
                $gradeColors = ['S' => '#22c55e', 'A' => '#10b981', 'B' => '#f59e0b', 'C' => '#f97316', 'D' => '#ef4444'];
                $color = $gradeColors[$grade] ?? '#6b7280';
            @endphp
            <div style="display: flex; align-items: center; gap: 10px; padding: 10px 0; border-bottom: 1px solid var(--border);">
                <span style="width: 28px; height: 28px; display: flex; align-items: center; justify-content: center;
                     font-size: 13px; font-weight: 800; color: {{ $color }}; background: {{ $color }}15;
                     border-radius: 6px; border: 1px solid {{ $color }}30;">{{ $grade }}</span>
                <div style="flex: 1;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 4px;">
                        <span style="font-size: 12px; color: var(--text-muted);">{{ $stats['range'][0] }}-{{ $stats['range'][1] }} score</span>
                        <span style="font-size: 13px; font-weight: 700; color: {{ $stats['rate'] >= 60 ? 'var(--accent)' : ($stats['rate'] >= 40 ? 'var(--yellow)' : 'var(--red)') }};">
                            {{ $stats['rate'] }}% <span style="font-weight: 400; font-size: 11px; color: var(--text-muted);">({{ $stats['correct'] }}/{{ $stats['total'] }})</span>
                        </span>
                    </div>
                    <div style="height: 6px; background: rgba(255,255,255,0.06); border-radius: 3px; overflow: hidden;">
                        <div style="width: {{ $stats['rate'] }}%; height: 100%; background: {{ $color }}; border-radius: 3px; transition: width 1s ease;"></div>
                    </div>
                </div>
            </div>
        @endforeach

        <div style="margin-top: 12px; padding: 10px; background: rgba(34,197,94,0.06); border-radius: var(--radius-sm); font-size: 12px; color: var(--text-secondary);">
            💡 <strong>Insight:</strong> Semakin tinggi grade, seharusnya semakin akurat. Kalau Grade S masih < 60%, engine perlu di-tune.
        </div>
    </div>

    <!-- Accuracy by Market -->
    <div class="card slide-up">
        <div class="card-header">
            <span class="card-title">📊 Akurasi per Bet Type</span>
        </div>
        @foreach([
            ['1X2 Result', $statsByBetType['1x2'], 'var(--accent)', 'ri-focus-2-line'],
            ['Over/Under 2.5', $statsByBetType['over_25'], 'var(--cyan)', 'ri-bar-chart-line'],
            ['BTTS', $statsByBetType['btts'], 'var(--purple)', 'ri-football-line'],
        ] as [$label, $stats, $color, $icon])
            <div style="padding: 14px 0; border-bottom: 1px solid var(--border);">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px;">
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <i class="{{ $icon }}" style="color: {{ $color }}; font-size: 16px;"></i>
                        <span style="font-size: 13px; font-weight: 600;">{{ $label }}</span>
                    </div>
                    <span style="font-size: 18px; font-weight: 800; color: {{ $stats['rate'] >= 55 ? 'var(--accent)' : ($stats['rate'] >= 40 ? 'var(--yellow)' : 'var(--red)') }};">
                        {{ $stats['rate'] }}%
                    </span>
                </div>
                <div style="height: 8px; background: rgba(255,255,255,0.06); border-radius: 4px; overflow: hidden;">
                    <div style="width: {{ $stats['rate'] }}%; height: 100%; background: {{ $color }}; border-radius: 4px; transition: width 1s ease;"></div>
                </div>
                <div style="font-size: 11px; color: var(--text-muted); margin-top: 4px;">
                    {{ $stats['correct'] }} benar dari {{ $stats['total'] }} prediksi
                </div>
            </div>
        @endforeach

        <!-- Accuracy by League (Top 5) -->
        <div style="margin-top: 16px;">
            <div style="font-size: 12px; font-weight: 700; color: var(--text-primary); margin-bottom: 8px;">🏆 Top Liga Akurasi</div>
            @foreach($statsByLeague->take(5) as $stat)
                <div style="display: flex; align-items: center; justify-content: space-between; padding: 6px 0;">
                    <div style="display: flex; align-items: center; gap: 6px;">
                        @if($stat['league'] && $stat['league']->logo)
                            <img src="{{ $stat['league']->logo }}" style="width: 16px; height: 16px;" loading="lazy">
                        @endif
                        <span style="font-size: 12px;">{{ Str::limit($stat['league']->name ?? 'Unknown', 20) }}</span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 6px;">
                        <span style="font-size: 12px; font-weight: 700; color: {{ $stat['rate'] >= 55 ? 'var(--accent)' : 'var(--text-muted)' }};">{{ $stat['rate'] }}%</span>
                        <span style="font-size: 10px; color: var(--text-muted);">({{ $stat['correct'] }}/{{ $stat['total'] }})</span>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>

<!-- Prediction History List -->
<div class="section-title">
    <h2>📝 Riwayat Prediksi</h2>
</div>

<!-- Filter -->
<div style="display: flex; gap: 8px; margin-bottom: 16px; flex-wrap: wrap;">
    <a href="{{ route('history.index') }}" class="tab {{ !request('outcome') ? 'active' : '' }}">Semua</a>
    <a href="{{ route('history.index', ['outcome' => 'correct']) }}" class="tab {{ request('outcome') === 'correct' ? 'active' : '' }}">✓ Benar</a>
    <a href="{{ route('history.index', ['outcome' => 'wrong']) }}" class="tab {{ request('outcome') === 'wrong' ? 'active' : '' }}">✗ Salah</a>
</div>

@if($predictions->count() > 0)
    @foreach($predictions as $p)
        @php $fix = $p->fixture; @endphp
        <div class="card" style="margin-bottom: 8px; padding: 12px 16px;">
            <div style="display: flex; align-items: center; justify-content: space-between;">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <div style="width: 30px; height: 30px; border-radius: 50%; display: flex; align-items: center; justify-content: center;
                        {{ $p->is_correct ? 'background: rgba(34,197,94,0.15); color: var(--accent);' : 'background: rgba(239,68,68,0.15); color: var(--red);' }}">
                        {{ $p->is_correct ? '✓' : '✗' }}
                    </div>
                    <div>
                        <a href="{{ route('fixtures.show', $fix) }}" style="font-size: 14px; font-weight: 700; color: var(--text-primary); text-decoration: none;">
                            {{ $fix->homeTeam->name ?? '' }} {{ $fix->home_goals }}-{{ $fix->away_goals }} {{ $fix->awayTeam->name ?? '' }}
                        </a>
                        <div style="font-size: 12px; color: var(--text-muted);">
                            {{ $fix->league->name ?? '' }} • {{ $fix->match_date ? $fix->match_date->format('d/m/Y') : '' }}
                        </div>
                    </div>
                </div>
                <div style="display: flex; align-items: center; gap: 8px;">
                    @if($p->confidence_score)
                        <span style="width: 22px; height: 22px; display: flex; align-items: center; justify-content: center;
                             font-size: 10px; font-weight: 800; color: {{ $p->confidence_color }}; background: {{ $p->confidence_color }}20; border-radius: 4px;">
                            {{ $p->confidence_grade }}
                        </span>
                    @endif
                    <div style="text-align: right;">
                        <div style="font-size: 12px;">
                            Pred: <span style="font-weight: 700;">{{ $p->predicted_outcome }}</span>
                        </div>
                        <div style="font-size: 11px; color: var(--text-muted);">
                            Actual: <span style="font-weight: 600;">{{ $p->actual_outcome ?? $fix->result }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endforeach

    <div class="pagination">
        {{ $predictions->links() }}
    </div>
@else
    <div class="card">
        <div class="empty-state">
            <i class="ri-bar-chart-2-line"></i>
            <h3>Belum ada data history</h3>
            <p>Data akan muncul setelah prediksi dievaluasi terhadap hasil pertandingan</p>
        </div>
    </div>
@endif
@endsection

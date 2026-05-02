@extends('layouts.app')
@section('title', ($fixture->homeTeam->name ?? '') . ' vs ' . ($fixture->awayTeam->name ?? ''))

@section('content')
<div class="page-header">
    <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 6px;">
        @if($fixture->league && $fixture->league->logo)
            <img src="{{ $fixture->league->logo }}" alt="" style="width:24px;height:24px;">
        @endif
        <span style="color: var(--text-secondary); font-size: 14px;">{{ $fixture->league->name ?? '' }} • {{ $fixture->round ?? '' }}</span>
        @if($fixture->status === 'FT')
            <span class="status-badge ft">FT</span>
        @elseif(in_array($fixture->status, ['1H','2H','HT']))
            <span class="status-badge live">LIVE {{ $fixture->elapsed }}'</span>
        @else
            <span class="status-badge ns">{{ $fixture->match_date ? $fixture->match_date->format('d M Y H:i') : '' }}</span>
        @endif
    </div>
</div>

<!-- Match Header -->
<div class="card slide-up" style="margin-bottom: 24px; text-align: center; padding: 36px; position: relative; overflow: hidden;">
    <div style="position: absolute; top: 0; left: 0; right: 0; height: 3px; background: linear-gradient(90deg, var(--cyan), var(--accent), var(--purple));"></div>
    <div style="display: flex; align-items: center; justify-content: center; gap: 40px;">
        <div style="text-align: center; flex: 1;">
            @if($fixture->homeTeam && $fixture->homeTeam->logo)
                <img src="{{ $fixture->homeTeam->logo }}" style="width:64px;height:64px;margin-bottom:10px;" loading="lazy">
            @endif
            <div style="font-size: 18px; font-weight: 700;">{{ $fixture->homeTeam->name ?? 'TBD' }}</div>
            <div style="display: flex; gap: 6px; justify-content: center; margin-top: 6px; flex-wrap: wrap;">
                <span style="font-size: 10px; padding: 2px 8px; background: rgba(6,182,212,0.1); color: var(--cyan); border-radius: 4px;">
                    ELO {{ $fixture->homeTeam->elo_rating ?? '-' }}
                </span>
                @if($prediction && $prediction->home_strength)
                    <span style="font-size: 10px; padding: 2px 8px; background: {{ \App\Models\Prediction::strengthColor($prediction->home_strength) }}15;
                         color: {{ \App\Models\Prediction::strengthColor($prediction->home_strength) }}; border-radius: 4px;">
                        💪 {{ $prediction->home_strength }}
                    </span>
                @endif
            </div>
        </div>

        <div>
            @if($fixture->status === 'FT' || in_array($fixture->status, ['1H','2H','HT']))
                <div style="font-size: 48px; font-weight: 900; letter-spacing: -2px;">
                    {{ $fixture->home_goals }} <span style="color: var(--text-muted); font-size: 32px;">-</span> {{ $fixture->away_goals }}
                </div>
                @if($fixture->home_goals_ht !== null)
                    <div style="font-size: 13px; color: var(--text-muted);">HT: {{ $fixture->home_goals_ht }}-{{ $fixture->away_goals_ht }}</div>
                @endif
            @else
                <div style="font-size: 28px; font-weight: 800; color: var(--accent);">VS</div>
                <div style="font-size: 14px; color: var(--text-secondary); margin-top: 4px;">
                    {{ $fixture->match_date ? $fixture->match_date->format('H:i') : '' }}
                </div>
                @if($prediction && $prediction->xg_home !== null)
                    <div style="font-size: 11px; color: var(--text-muted); margin-top: 6px; padding: 3px 10px; background: rgba(255,255,255,0.03); border-radius: 4px;">
                        xG {{ number_format($prediction->xg_home, 1) }} - {{ number_format($prediction->xg_away, 1) }}
                    </div>
                @endif
            @endif
        </div>

        <div style="text-align: center; flex: 1;">
            @if($fixture->awayTeam && $fixture->awayTeam->logo)
                <img src="{{ $fixture->awayTeam->logo }}" style="width:64px;height:64px;margin-bottom:10px;" loading="lazy">
            @endif
            <div style="font-size: 18px; font-weight: 700;">{{ $fixture->awayTeam->name ?? 'TBD' }}</div>
            <div style="display: flex; gap: 6px; justify-content: center; margin-top: 6px; flex-wrap: wrap;">
                <span style="font-size: 10px; padding: 2px 8px; background: rgba(168,85,247,0.1); color: var(--purple); border-radius: 4px;">
                    ELO {{ $fixture->awayTeam->elo_rating ?? '-' }}
                </span>
                @if($prediction && $prediction->away_strength)
                    <span style="font-size: 10px; padding: 2px 8px; background: {{ \App\Models\Prediction::strengthColor($prediction->away_strength) }}15;
                         color: {{ \App\Models\Prediction::strengthColor($prediction->away_strength) }}; border-radius: 4px;">
                        💪 {{ $prediction->away_strength }}
                    </span>
                @endif
            </div>
        </div>
    </div>

    @if($fixture->venue)
        <div style="margin-top: 16px; font-size: 13px; color: var(--text-muted);">
            <i class="ri-map-pin-line"></i> {{ $fixture->venue }}
            @if($fixture->referee) • <i class="ri-user-line"></i> {{ $fixture->referee }} @endif
        </div>
    @endif
</div>

<!-- Prediction Section -->
@if($prediction)
<div class="grid-2" style="margin-bottom: 24px;">
    <!-- 1X2 Prediction -->
    <div class="card slide-up" style="position: relative; overflow: hidden;">
        <div style="position: absolute; top: 0; left: 0; right: 0; height: 3px; background: linear-gradient(90deg,
            var(--accent) 0%, var(--accent) {{ $prediction->home_win_prob }}%,
            var(--yellow) {{ $prediction->home_win_prob }}%, var(--yellow) {{ $prediction->home_win_prob + $prediction->draw_prob }}%,
            var(--accent-2) {{ $prediction->home_win_prob + $prediction->draw_prob }}%, var(--accent-2) 100%);"></div>
        <div class="card-header" style="margin-top: 4px;">
            <span class="card-title">🎯 Prediksi 1X2</span>
            <div style="display: flex; align-items: center; gap: 6px;">
                @if($prediction->confidence_score)
                    <span style="display: inline-flex; align-items: center; gap: 4px; padding: 3px 8px;
                        background: {{ $prediction->confidence_color }}15; color: {{ $prediction->confidence_color }};
                        font-size: 12px; font-weight: 800; border-radius: 6px; border: 1px solid {{ $prediction->confidence_color }}30;">
                        {{ $prediction->confidence_grade }} <span style="font-weight: 500; font-size: 10px;">{{ $prediction->confidence_score }}/100</span>
                    </span>
                @endif
                <span class="pred-badge {{ $prediction->risk_level === 'low' ? 'green' : ($prediction->risk_level === 'medium' ? 'yellow' : 'red') }}">
                    {{ ucfirst($prediction->risk_level) }}
                </span>
            </div>
        </div>

        <!-- Premium Probability Blocks -->
        <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 8px; margin-bottom: 16px;">
            @foreach([
                [$fixture->homeTeam->name ?? 'Home', $prediction->home_win_prob, 'var(--accent)', $prediction->predicted_outcome === 'HOME'],
                ['Draw', $prediction->draw_prob, 'var(--yellow)', $prediction->predicted_outcome === 'DRAW'],
                [$fixture->awayTeam->name ?? 'Away', $prediction->away_win_prob, 'var(--accent-2)', $prediction->predicted_outcome === 'AWAY'],
            ] as [$label, $prob, $color, $isWinner])
            <div style="text-align: center; padding: 14px 8px; border-radius: var(--radius-sm); position: relative; overflow: hidden;
                 background: {{ $isWinner ? $color . '15' : 'rgba(255,255,255,0.03)' }};
                 border: 1px solid {{ $isWinner ? $color . '40' : 'var(--border)' }};">
                @if($isWinner)
                    <div style="position: absolute; top: 6px; right: 6px; font-size: 10px;">✅</div>
                @endif
                <div style="font-size: 24px; font-weight: 900; color: {{ $prob >= 50 ? $color : ($prob >= 30 ? 'var(--text-primary)' : 'var(--text-muted)') }};">
                    {{ number_format($prob, 1) }}%
                </div>
                <div style="font-size: 11px; color: var(--text-muted); margin-top: 4px;">{{ Str::limit($label, 15) }}</div>
                <!-- Mini bar -->
                <div style="height: 4px; background: rgba(255,255,255,0.06); border-radius: 2px; margin-top: 8px; overflow: hidden;">
                    <div style="width: {{ $prob }}%; height: 100%; background: {{ $color }}; border-radius: 2px; transition: width 1s ease;"></div>
                </div>
            </div>
            @endforeach
        </div>

        <!-- Prediction Result -->
        @php
            $outcomeLabel = match($prediction->predicted_outcome) {
                'HOME' => $fixture->homeTeam->name . ' Win',
                'AWAY' => $fixture->awayTeam->name . ' Win',
                'DRAW' => 'Draw',
                default => '-',
            };
        @endphp
        <div style="text-align: center; padding: 14px; background: linear-gradient(135deg, rgba(34,197,94,0.06), rgba(59,130,246,0.04)); border-radius: var(--radius-sm); border: 1px solid rgba(34,197,94,0.1);">
            <div style="font-size: 11px; color: var(--text-muted); margin-bottom: 4px;">PREDIKSI AI</div>
            <div style="font-size: 22px; font-weight: 900; color: var(--accent);">{{ $outcomeLabel }}</div>
            <div style="font-size: 15px; color: var(--text-secondary); margin-top: 4px;">
                Skor: <strong style="color: var(--text-primary);">{{ $prediction->predicted_score }}</strong>
            </div>
        </div>
    </div>

    <!-- Over/Under & BTTS -->
    <div class="card slide-up">
        <div class="card-header">
            <span class="card-title">📊 Over/Under & BTTS</span>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px;">
            @foreach([
                ['Over 1.5', $prediction->over_15_prob, true],
                ['Under 1.5', 100 - $prediction->over_15_prob, false],
                ['Over 2.5', $prediction->over_25_prob, true],
                ['Under 2.5', 100 - $prediction->over_25_prob, false],
                ['Over 3.5', $prediction->over_35_prob, true],
                ['Under 3.5', 100 - $prediction->over_35_prob, false],
            ] as [$label, $prob, $isOver])
                @php
                    $probColor = $prob >= 65 ? 'var(--accent)' : ($prob >= 50 ? '#10b981' : ($prob >= 35 ? 'var(--yellow)' : 'var(--text-muted)'));
                    $bgColor = $prob >= 60 ? 'rgba(34,197,94,0.06)' : ($prob >= 40 ? 'rgba(245,158,11,0.04)' : 'rgba(255,255,255,0.02)');
                @endphp
                <div style="padding: 10px 12px; background: {{ $bgColor }}; border-radius: var(--radius-sm); border: 1px solid {{ $prob >= 60 ? 'rgba(34,197,94,0.15)' : 'var(--border)' }};">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                        <span style="font-size: 12px; color: var(--text-muted);">{{ $label }}</span>
                        <span style="font-size: 16px; font-weight: 800; color: {{ $probColor }};">{{ number_format($prob, 0) }}%</span>
                    </div>
                    <div style="height: 4px; background: rgba(255,255,255,0.06); border-radius: 2px; overflow: hidden;">
                        <div style="width: {{ $prob }}%; height: 100%; background: {{ $probColor }}; border-radius: 2px; transition: width 1s ease;"></div>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- BTTS -->
        <div style="margin-top: 12px; padding: 14px; background: linear-gradient(135deg, rgba(168,85,247,0.08), rgba(236,72,153,0.06)); border-radius: var(--radius-sm); border: 1px solid rgba(168,85,247,0.15);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                <span style="font-size: 13px; color: var(--purple); font-weight: 600;">⚽ BTTS (Both Teams To Score)</span>
                <span style="font-size: 20px; font-weight: 900; color: var(--purple);">{{ number_format($prediction->btts_prob, 0) }}%</span>
            </div>
            <div style="display: flex; gap: 4px;">
                <div style="flex: {{ $prediction->btts_prob }}; height: 8px; background: var(--purple); border-radius: 4px 0 0 4px;"></div>
                <div style="flex: {{ 100 - $prediction->btts_prob }}; height: 8px; background: rgba(255,255,255,0.06); border-radius: 0 4px 4px 0;"></div>
            </div>
            <div style="display: flex; justify-content: space-between; margin-top: 4px; font-size: 11px; color: var(--text-muted);">
                <span>Yes {{ number_format($prediction->btts_prob, 0) }}%</span>
                <span>No {{ number_format(100 - $prediction->btts_prob, 0) }}%</span>
            </div>
        </div>
    </div>
</div>

<!-- Correct Score Predictions -->
@if($prediction->correct_scores && count($prediction->correct_scores) > 0)
<div class="card slide-up" style="margin-bottom: 24px;">
    <div class="card-header">
        <span class="card-title">🎲 Top Predicted Scores</span>
    </div>
    <div style="display: flex; gap: 12px; flex-wrap: wrap;">
        @foreach($prediction->correct_scores as $cs)
            <div style="flex: 1; min-width: 100px; text-align: center; padding: 16px; background: rgba(255,255,255,0.03); border-radius: var(--radius-sm); border: 1px solid var(--border);">
                <div style="font-size: 24px; font-weight: 800;">{{ $cs['score'] }}</div>
                <div style="font-size: 13px; color: var(--text-secondary); margin-top: 4px;">{{ $cs['probability'] }}%</div>
            </div>
        @endforeach
    </div>
</div>
@endif
@endif

@if($prediction)
<!-- Phase 1: AI Confidence Score -->
<div class="card slide-up" style="margin-bottom: 24px;">
    <div class="card-header">
        <span class="card-title">🤖 AI Confidence Score</span>
        <span style="font-size: 28px; font-weight: 900; color: {{ $prediction->confidence_color }};">
            {{ $prediction->confidence_grade }}
        </span>
    </div>

    <div style="display: flex; align-items: center; gap: 24px; margin-bottom: 20px; flex-wrap: wrap;">
        <!-- Confidence Score Circle -->
        <div style="position: relative; width: 100px; height: 100px; flex-shrink: 0;">
            <svg viewBox="0 0 36 36" style="transform: rotate(-90deg); width: 100px; height: 100px;">
                <path d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831"
                      fill="none" stroke="rgba(255,255,255,0.06)" stroke-width="2.5"/>
                <path d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831"
                      fill="none" stroke="{{ $prediction->confidence_color }}"
                      stroke-width="2.5" stroke-linecap="round"
                      stroke-dasharray="{{ $prediction->confidence_score ?? 0 }}, 100"/>
            </svg>
            <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); text-align: center;">
                <div style="font-size: 22px; font-weight: 900; color: {{ $prediction->confidence_color }};">{{ $prediction->confidence_score ?? 0 }}</div>
                <div style="font-size: 9px; color: var(--text-muted);">/100</div>
            </div>
        </div>

        <!-- Confidence Breakdown -->
        <div style="flex: 1; min-width: 200px;">
            @if($prediction->confidence_breakdown)
                @foreach([
                    ['Poisson', 'poisson', '#3b82f6'],
                    ['ELO', 'elo', '#8b5cf6'],
                    ['Form', 'form', '#22c55e'],
                    ['H2H', 'h2h', '#f59e0b'],
                    ['API', 'api', '#06b6d4'],
                    ['Gemini AI', 'gemini', '#ec4899'],
                ] as [$label, $key, $color])
                    @php $val = $prediction->confidence_breakdown[$key] ?? 0; @endphp
                    @if($val > 0)
                    <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 5px;">
                        <span style="font-size: 11px; color: var(--text-muted); width: 60px;">{{ $label }}</span>
                        <div style="flex: 1; height: 6px; background: rgba(255,255,255,0.06); border-radius: 3px; overflow: hidden;">
                            <div style="width: {{ $val }}%; height: 100%; background: {{ $color }}; border-radius: 3px; transition: width 1s ease;"></div>
                        </div>
                        <span style="font-size: 11px; font-weight: 600; color: {{ $color }}; width: 30px; text-align: right;">{{ $val }}</span>
                    </div>
                    @endif
                @endforeach
            @endif
        </div>
    </div>
</div>

<!-- Phase 1: xG + Strength Score -->
<div class="grid-2" style="margin-bottom: 24px;">
    <!-- xG Comparison -->
    <div class="card slide-up">
        <div class="card-header">
            <span class="card-title">⚽ Expected Goals (xG)</span>
        </div>
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px;">
            <div style="text-align: center;">
                <div style="font-size: 32px; font-weight: 900; color: var(--cyan);">{{ number_format($prediction->xg_home ?? 0, 2) }}</div>
                <div style="font-size: 12px; color: var(--text-muted);">{{ $fixture->homeTeam->name ?? '' }}</div>
            </div>
            <div style="font-size: 14px; color: var(--text-muted); font-weight: 600;">VS</div>
            <div style="text-align: center;">
                <div style="font-size: 32px; font-weight: 900; color: var(--purple);">{{ number_format($prediction->xg_away ?? 0, 2) }}</div>
                <div style="font-size: 12px; color: var(--text-muted);">{{ $fixture->awayTeam->name ?? '' }}</div>
            </div>
        </div>
        <!-- xG Bar -->
        @php
            $totalXg = max(0.1, ($prediction->xg_home ?? 0) + ($prediction->xg_away ?? 0));
            $homeXgPct = ($prediction->xg_home ?? 0) / $totalXg * 100;
        @endphp
        <div style="height: 10px; background: var(--purple); border-radius: 5px; overflow: hidden;">
            <div style="width: {{ $homeXgPct }}%; height: 100%; background: var(--cyan); transition: width 1s ease;"></div>
        </div>
        <div style="display: flex; justify-content: space-between; margin-top: 6px; font-size: 11px; color: var(--text-muted);">
            <span>Total xG: {{ number_format($totalXg, 2) }}</span>
            <span>{{ $totalXg > 2.5 ? '🔥 High Scoring Expected' : '🛡️ Low Scoring Expected' }}</span>
        </div>
    </div>

    <!-- Match Strength Score -->
    <div class="card slide-up">
        <div class="card-header">
            <span class="card-title">💪 Match Strength Score</span>
        </div>
        <div style="display: flex; justify-content: space-between; margin-bottom: 16px;">
            <div style="text-align: center;">
                <div style="font-size: 28px; font-weight: 900; color: {{ \App\Models\Prediction::strengthColor($prediction->home_strength) }};">
                    {{ $prediction->home_strength ?? 0 }}
                </div>
                <div style="font-size: 11px; color: var(--text-muted);">{{ $prediction->home_strength_badge }}</div>
            </div>
            <div style="text-align: center;">
                <div style="font-size: 28px; font-weight: 900; color: {{ \App\Models\Prediction::strengthColor($prediction->away_strength) }};">
                    {{ $prediction->away_strength ?? 0 }}
                </div>
                <div style="font-size: 11px; color: var(--text-muted);">{{ $prediction->away_strength_badge }}</div>
            </div>
        </div>

        <!-- Attack/Defense Bars -->
        @foreach([
            ['⚔️ Attack', $prediction->home_attack_score ?? 50, $prediction->away_attack_score ?? 50],
            ['🛡️ Defense', $prediction->home_defense_score ?? 50, $prediction->away_defense_score ?? 50],
        ] as [$label, $homeVal, $awayVal])
        <div style="margin-bottom: 10px;">
            <div style="display: flex; justify-content: space-between; font-size: 11px; color: var(--text-muted); margin-bottom: 4px;">
                <span>{{ $homeVal }}</span>
                <span>{{ $label }}</span>
                <span>{{ $awayVal }}</span>
            </div>
            <div style="display: flex; gap: 4px;">
                <div style="flex: 1; height: 8px; background: rgba(255,255,255,0.06); border-radius: 4px; overflow: hidden; direction: rtl;">
                    <div style="width: {{ $homeVal }}%; height: 100%; background: var(--cyan); border-radius: 4px;"></div>
                </div>
                <div style="flex: 1; height: 8px; background: rgba(255,255,255,0.06); border-radius: 4px; overflow: hidden;">
                    <div style="width: {{ $awayVal }}%; height: 100%; background: var(--purple); border-radius: 4px;"></div>
                </div>
            </div>
        </div>
        @endforeach
    </div>
</div>

<!-- Phase 1: Goal Trend + Stats -->
<div class="grid-2" style="margin-bottom: 24px;">
    <!-- Goal Trend Chart -->
    <div class="card slide-up">
        <div class="card-header">
            <span class="card-title">📈 Goal Trend (Last 10)</span>
        </div>
        @foreach([
            [$fixture->homeTeam->name ?? '', $prediction->home_goal_trend ?? [], 'var(--cyan)'],
            [$fixture->awayTeam->name ?? '', $prediction->away_goal_trend ?? [], 'var(--purple)'],
        ] as [$teamName, $goals, $color])
        <div style="margin-bottom: 14px;">
            <div style="font-size: 12px; color: var(--text-muted); margin-bottom: 6px;">
                {{ $teamName }}
                @if(count($goals) > 0)
                    <span style="color: {{ $color }}; font-weight: 700;">Avg: {{ number_format(array_sum($goals) / count($goals), 1) }}</span>
                @endif
            </div>
            <div style="display: flex; align-items: flex-end; gap: 3px; height: 40px;">
                @foreach($goals as $g)
                    <div style="flex: 1; background: {{ $color }}; border-radius: 2px 2px 0 0; height: {{ max(4, min(100, $g * 25)) }}%;
                         opacity: {{ 0.4 + (0.6 * ($loop->index / max(1, count($goals) - 1))) }};" title="{{ $g }} gol"></div>
                @endforeach
                @if(count($goals) === 0)
                    <span style="font-size: 11px; color: var(--text-muted);">No data</span>
                @endif
            </div>
        </div>
        @endforeach
    </div>

    <!-- Team Stats -->
    <div class="card slide-up">
        <div class="card-header">
            <span class="card-title">📊 Key Stats</span>
        </div>
        <div style="display: grid; grid-template-columns: 1fr auto 1fr; gap: 10px; font-size: 13px;">
            @foreach([
                ['Clean Sheet Rate', $prediction->home_clean_sheet_rate ?? 0, $prediction->away_clean_sheet_rate ?? 0, '%'],
                ['Over 2.5 Rate', $prediction->home_over25_rate ?? 0, $prediction->away_over25_rate ?? 0, '%'],
                ['xG per Match', $prediction->xg_home ?? 0, $prediction->xg_away ?? 0, ''],
            ] as [$label, $homeVal, $awayVal, $suffix])
            <div style="text-align: center; padding: 10px; background: rgba(255,255,255,0.03); border-radius: var(--radius-xs);">
                <div style="font-size: 18px; font-weight: 700; color: var(--cyan);">{{ number_format($homeVal, $suffix === '%' ? 0 : 2) }}{{ $suffix }}</div>
            </div>
            <div style="display: flex; align-items: center; font-size: 11px; color: var(--text-muted); text-align: center;">{{ $label }}</div>
            <div style="text-align: center; padding: 10px; background: rgba(255,255,255,0.03); border-radius: var(--radius-xs);">
                <div style="font-size: 18px; font-weight: 700; color: var(--purple);">{{ number_format($awayVal, $suffix === '%' ? 0 : 2) }}{{ $suffix }}</div>
            </div>
            @endforeach
        </div>

        <!-- AI Analysis -->
        @if($prediction->ai_analysis)
        <div style="margin-top: 16px; padding: 12px; background: rgba(236, 72, 153, 0.08); border-radius: var(--radius-xs); border: 1px solid rgba(236, 72, 153, 0.15);">
            <div style="font-size: 11px; color: var(--pink); margin-bottom: 4px; font-weight: 600;">🤖 AI Analysis</div>
            <div style="font-size: 13px; color: var(--text-secondary); line-height: 1.6;">{{ $prediction->ai_analysis }}</div>
        </div>
        @endif
    </div>
</div>
@endif

<!-- H2H & Form -->
<div class="grid-2" style="margin-bottom: 24px;">
    <!-- Home Team Form -->
    <div class="card slide-up">
        <div class="card-header">
            <span class="card-title">📈 Form {{ $fixture->homeTeam->name ?? '' }}</span>
        </div>
        @if($homeForm->count() > 0)
            <div class="form-guide" style="margin-bottom: 14px;">
                @foreach($homeForm as $match)
                    @php
                        $isHome = $match->home_team_id == $fixture->home_team_id;
                        $scored = $isHome ? $match->home_goals : $match->away_goals;
                        $conceded = $isHome ? $match->away_goals : $match->home_goals;
                        $result = $scored > $conceded ? 'W' : ($scored == $conceded ? 'D' : 'L');
                    @endphp
                    <span class="form-dot {{ $result }}">{{ $result }}</span>
                @endforeach
            </div>
            @foreach($homeForm as $match)
                <div style="display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid var(--border); font-size: 13px;">
                    <span style="color: var(--text-muted);">{{ $match->match_date->format('d/m') }}</span>
                    <span>{{ $match->homeTeam->name ?? '' }} {{ $match->home_goals }}-{{ $match->away_goals }} {{ $match->awayTeam->name ?? '' }}</span>
                </div>
            @endforeach
        @else
            <p style="color: var(--text-muted); font-size: 13px;">Belum ada data</p>
        @endif
    </div>

    <!-- Away Team Form -->
    <div class="card slide-up">
        <div class="card-header">
            <span class="card-title">📈 Form {{ $fixture->awayTeam->name ?? '' }}</span>
        </div>
        @if($awayForm->count() > 0)
            <div class="form-guide" style="margin-bottom: 14px;">
                @foreach($awayForm as $match)
                    @php
                        $isHome = $match->home_team_id == $fixture->away_team_id;
                        $scored = $isHome ? $match->home_goals : $match->away_goals;
                        $conceded = $isHome ? $match->away_goals : $match->home_goals;
                        $result = $scored > $conceded ? 'W' : ($scored == $conceded ? 'D' : 'L');
                    @endphp
                    <span class="form-dot {{ $result }}">{{ $result }}</span>
                @endforeach
            </div>
            @foreach($awayForm as $match)
                <div style="display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid var(--border); font-size: 13px;">
                    <span style="color: var(--text-muted);">{{ $match->match_date->format('d/m') }}</span>
                    <span>{{ $match->homeTeam->name ?? '' }} {{ $match->home_goals }}-{{ $match->away_goals }} {{ $match->awayTeam->name ?? '' }}</span>
                </div>
            @endforeach
        @else
            <p style="color: var(--text-muted); font-size: 13px;">Belum ada data</p>
        @endif
    </div>
</div>

<!-- Head to Head -->
<div class="card slide-up" style="margin-bottom: 24px;">
    <div class="card-header">
        <span class="card-title">🤝 Head to Head</span>
    </div>
    @if($h2h->count() > 0)
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Home</th>
                        <th style="text-align:center;">Skor</th>
                        <th>Away</th>
                        <th>Liga</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($h2h as $match)
                        <tr>
                            <td style="color: var(--text-muted); font-size: 13px;">{{ $match->match_date->format('d/m/Y') }}</td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    @if($match->homeTeam && $match->homeTeam->logo)
                                        <img src="{{ $match->homeTeam->logo }}" style="width:20px;height:20px;">
                                    @endif
                                    {{ $match->homeTeam->name ?? '' }}
                                </div>
                            </td>
                            <td style="text-align: center; font-weight: 700; font-size: 16px;">{{ $match->home_goals }} - {{ $match->away_goals }}</td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    @if($match->awayTeam && $match->awayTeam->logo)
                                        <img src="{{ $match->awayTeam->logo }}" style="width:20px;height:20px;">
                                    @endif
                                    {{ $match->awayTeam->name ?? '' }}
                                </div>
                            </td>
                            <td style="color: var(--text-muted); font-size: 13px;">{{ $match->league->name ?? '' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <p style="color: var(--text-muted); font-size: 13px;">Belum ada data head-to-head</p>
    @endif
</div>

@if($prediction && $fixture->status === 'NS')
<div style="text-align: center; margin-top: 20px;">
    <a href="{{ route('parlays.create') }}?add={{ $prediction->id }}" class="btn btn-primary">
        <i class="ri-add-circle-line"></i> Tambahkan ke Parlay
    </a>
</div>
@endif
@endsection

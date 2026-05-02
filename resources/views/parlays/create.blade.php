@extends('layouts.app')
@section('title', 'Parlay Builder')

@section('content')
<div class="page-header">
    <h1>🎯 Parlay Builder</h1>
    <p>Buat kombinasi parlay dari prediksi terbaik — powered by AI</p>
</div>

<!-- Phase 3: Auto Safe Parlay -->
@if($autoSafe)
<div class="card slide-up" style="margin-bottom: 28px; border: 1px solid rgba(34,197,94,0.2); position: relative; overflow: hidden;">
    <div style="position: absolute; top: 0; left: 0; right: 0; height: 3px; background: var(--gradient-1);"></div>
    <div class="card-header" style="margin-top: 4px;">
        <span class="card-title">🤖 Auto Safe Parlay</span>
        <div style="display: flex; align-items: center; gap: 8px;">
            <span style="font-size: 12px; color: var(--accent); background: rgba(34,197,94,0.1); padding: 3px 8px; border-radius: 6px;">
                Safety: {{ $autoSafe['safety_score'] }}/100
            </span>
            <span class="pred-badge green">{{ $autoSafe['combined_prob'] }}%</span>
        </div>
    </div>
    <p style="font-size: 13px; color: var(--text-secondary); margin-bottom: 14px;">{{ $autoSafe['description'] }}</p>

    @foreach($autoSafe['picks'] as $pick)
        <div class="rec-pick" style="border: 1px solid rgba(34,197,94,0.1);">
            <div>
                <div style="font-size: 13px; font-weight: 600;">{{ $pick['match'] }}</div>
                <div style="font-size: 11px; color: var(--text-muted);">{{ $pick['date'] }} • {{ $pick['league'] ?? '' }}</div>
            </div>
            <div style="display: flex; align-items: center; gap: 6px;">
                @if($pick['confidence_score'] ?? 0)
                    <span style="width: 22px; height: 22px; display: inline-flex; align-items: center; justify-content: center;
                        font-size: 10px; font-weight: 800; color: {{ $pick['confidence_color'] }}; background: {{ $pick['confidence_color'] }}20;
                        border-radius: 4px;">{{ $pick['confidence_grade'] }}</span>
                @endif
                <span class="pred-badge home">{{ $pick['bet_label'] }}</span>
                <span style="font-size: 11px; color: var(--text-secondary);">{{ $pick['probability'] }}%</span>
            </div>
        </div>
    @endforeach

    <div style="display: flex; gap: 8px; margin-top: 14px;">
        <form action="{{ route('parlays.store-recommended') }}" method="POST" style="flex: 1;">
            @csrf
            <input type="hidden" name="type" value="auto_safe">
            <button type="submit" class="btn btn-primary btn-sm" style="width: 100%; justify-content: center;">
                <i class="ri-shield-check-line"></i> Pasang Auto Safe Parlay
            </button>
        </form>
    </div>
</div>
@endif

<!-- Recommendations -->
@if(!empty($recommendations))
<div class="section-title">
    <h2>⚡ Rekomendasi Smart Parlay</h2>
</div>
<div class="grid-auto" style="margin-bottom: 32px;">
    @foreach($recommendations as $key => $rec)
        <div class="rec-card">
            <div class="rec-header">
                <span class="rec-title">{{ $rec['name'] }}</span>
                <div style="display: flex; align-items: center; gap: 6px;">
                    @if($rec['avg_confidence'] ?? 0)
                        <span style="font-size: 10px; color: var(--text-muted); background: rgba(255,255,255,0.05); padding: 2px 6px; border-radius: 4px;">
                            Avg {{ $rec['avg_confidence'] }}
                        </span>
                    @endif
                    <span class="pred-badge {{ $rec['combined_prob'] >= 25 ? 'green' : ($rec['combined_prob'] >= 10 ? 'yellow' : 'red') }}">
                        {{ number_format($rec['combined_prob'], 1) }}%
                    </span>
                </div>
            </div>
            <p class="rec-desc">{{ $rec['description'] }}</p>
            @foreach($rec['picks'] as $pick)
                <div class="rec-pick">
                    <div>
                        <div style="font-size: 13px; font-weight: 600;">{{ $pick['match'] }}</div>
                        <div style="font-size: 11px; color: var(--text-muted);">{{ $pick['date'] }} • {{ $pick['league'] ?? '' }}</div>
                    </div>
                    <div style="display: flex; align-items: center; gap: 6px;">
                        @if($pick['confidence_score'] ?? 0)
                            <span style="width: 20px; height: 20px; display: inline-flex; align-items: center; justify-content: center;
                                font-size: 9px; font-weight: 800; color: {{ $pick['confidence_color'] ?? 'var(--text-muted)' }};
                                background: {{ $pick['confidence_color'] ?? 'var(--text-muted)' }}20; border-radius: 3px;">
                                {{ $pick['confidence_grade'] ?? '-' }}
                            </span>
                        @endif
                        <span class="pred-badge home">{{ $pick['bet_label'] }}</span>
                        <span style="font-size: 11px; color: var(--text-secondary);">{{ $pick['probability'] }}%</span>
                    </div>
                </div>
            @endforeach
            <form action="{{ route('parlays.store-recommended') }}" method="POST" style="margin-top: 14px;">
                @csrf
                <input type="hidden" name="type" value="{{ $key }}">
                <button type="submit" class="btn btn-primary btn-sm" style="width: 100%; justify-content: center;">
                    <i class="ri-lightning-line"></i> Pasang Parlay Ini
                </button>
            </form>
        </div>
    @endforeach
</div>
@endif

<!-- Manual Parlay Builder -->
<div class="section-title">
    <h2>🔧 Custom Parlay</h2>
</div>

@if($predictions->count() > 0)
<form action="{{ route('parlays.store') }}" method="POST" id="parlayForm">
    @csrf

    <!-- Filter & Search Bar -->
    <div class="card" style="margin-bottom: 16px; padding: 16px;">
        <div style="display: flex; flex-wrap: wrap; gap: 10px; align-items: center;">
            <!-- Search -->
            <div style="position: relative; flex: 1; min-width: 200px;">
                <i class="ri-search-line" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--text-muted);"></i>
                <input type="text" id="builderSearch" placeholder="Cari tim..." class="form-input"
                       style="padding-left: 36px; height: 40px; font-size: 13px;" oninput="applyFilters()">
            </div>
            <!-- Filter: Liga -->
            <select id="filterLeague" class="form-select" style="min-width: 150px; height: 40px; font-size: 13px;" onchange="applyFilters()">
                <option value="">Semua Liga</option>
                @php
                    $leagues = $predictions->map(fn($p) => $p->fixture->league->name ?? '')->unique()->sort();
                @endphp
                @foreach($leagues as $league)
                    @if($league)
                        <option value="{{ strtolower($league) }}">{{ $league }}</option>
                    @endif
                @endforeach
            </select>
            <!-- Filter: Confidence -->
            <select id="filterConfidence" class="form-select" style="min-width: 140px; height: 40px; font-size: 13px;" onchange="applyFilters()">
                <option value="">Semua Bintang</option>
                <option value="4">⭐⭐⭐⭐+ (Sangat Yakin)</option>
                <option value="3">⭐⭐⭐+ (Yakin)</option>
                <option value="2">⭐⭐+ (Cukup)</option>
            </select>
            <!-- Sort -->
            <select id="sortBy" class="form-select" style="min-width: 140px; height: 40px; font-size: 13px;" onchange="sortCards()">
                <option value="confidence">Confidence ↓</option>
                <option value="time">Waktu ↑</option>
                <option value="league">Liga A-Z</option>
            </select>
        </div>
        <div style="margin-top: 10px; display: flex; justify-content: space-between; align-items: center;">
            <div style="font-size: 12px; color: var(--text-muted);">
                <span id="visibleCount">{{ $predictions->count() }}</span> / {{ $predictions->count() }} pertandingan
            </div>
            <div class="form-group" style="margin: 0;">
                <input type="text" name="name" class="form-input" placeholder="Nama Parlay (opsional)" style="height: 36px; font-size: 13px; max-width: 220px;">
            </div>
        </div>
    </div>

    <!-- Warning Banner (hidden by default) -->
    <div id="riskWarning" style="display: none; margin-bottom: 14px;" class="alert">
        <i class="ri-alert-line"></i>
        <span id="riskWarningText"></span>
    </div>

    <!-- Match cards container -->
    <div id="matchCardsContainer">
    @foreach($predictions->sortByDesc('confidence_score') as $index => $prediction)
        @php
            $fix = $prediction->fixture;
            // Determine best pick per category
            $probs1x2 = ['home' => $prediction->home_win_prob, 'draw' => $prediction->draw_prob, 'away' => $prediction->away_win_prob];
            $best1x2 = array_keys($probs1x2, max($probs1x2))[0];
            $best1x2Prob = max($probs1x2);
            $overProb = $prediction->over_25_prob;
            $bttsProb = $prediction->btts_prob;

            // AI recommendation: pick the overall strongest option
            $allOptions = [
                ['type' => '1x2', 'pick' => $best1x2, 'prob' => $best1x2Prob, 'label' => $best1x2 == 'home' ? 'Home Win' : ($best1x2 == 'away' ? 'Away Win' : 'Draw')],
                ['type' => 'over_under', 'pick' => $overProb >= 50 ? 'over_25' : 'under_25', 'prob' => max($overProb, 100 - $overProb), 'label' => $overProb >= 50 ? 'Over 2.5' : 'Under 2.5'],
                ['type' => 'btts', 'pick' => $bttsProb >= 50 ? 'yes' : 'no', 'prob' => max($bttsProb, 100 - $bttsProb), 'label' => $bttsProb >= 50 ? 'BTTS Yes' : 'BTTS No'],
            ];
            usort($allOptions, fn($a, $b) => $b['prob'] <=> $a['prob']);
            $aiRekom = $allOptions[0];
        @endphp
        <div class="card builder-card" style="margin-bottom: 12px; padding: 16px;"
             id="pred-{{ $prediction->id }}"
             data-team="{{ strtolower(($fix->homeTeam->name ?? '') . ' ' . ($fix->awayTeam->name ?? '')) }}"
             data-league="{{ strtolower($fix->league->name ?? '') }}"
             data-confidence="{{ $prediction->confidence }}"
             data-time="{{ $fix->match_date ? $fix->match_date->timestamp : 0 }}">

            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px;">
                <div style="flex: 1;">
                    <div style="font-size: 15px; font-weight: 700;">
                        {{ $fix->homeTeam->name ?? '' }} vs {{ $fix->awayTeam->name ?? '' }}
                    </div>
                    <div style="font-size: 12px; color: var(--text-muted);">
                        {{ $fix->league->name ?? '' }} • {{ $fix->match_date ? $fix->match_date->format('d/m H:i') : '' }}
                    </div>
                </div>
                <div style="text-align: right; display: flex; align-items: center; gap: 6px;">
                    @if($prediction->confidence_score)
                        <span style="width: 26px; height: 26px; display: flex; align-items: center; justify-content: center;
                             font-size: 12px; font-weight: 800; color: {{ $prediction->confidence_color }};
                             background: {{ $prediction->confidence_color }}15; border: 1px solid {{ $prediction->confidence_color }}30;
                             border-radius: 6px;">{{ $prediction->confidence_grade }}</span>
                    @endif
                    <div>
                        <div style="font-size: 11px; color: var(--text-muted);">Skor: {{ $prediction->predicted_score ?? '-' }}</div>
                    </div>
                </div>
            </div>

            <!-- AI Recommendation Banner -->
            <div style="display: flex; gap: 6px; margin-bottom: 10px; flex-wrap: wrap; align-items: center;">
                <span style="font-size: 10px; padding: 3px 8px; border-radius: 4px; font-weight: 700;
                     background: {{ $aiRekom['prob'] >= 55 ? 'rgba(34,197,94,0.12)' : ($aiRekom['prob'] >= 45 ? 'rgba(245,158,11,0.12)' : 'rgba(239,68,68,0.12)') }};
                     color: {{ $aiRekom['prob'] >= 55 ? 'var(--accent)' : ($aiRekom['prob'] >= 45 ? 'var(--yellow)' : 'var(--red)') }};">
                    🤖 Rekom: {{ $aiRekom['label'] }} ({{ number_format($aiRekom['prob'], 0) }}%)
                    @if($aiRekom['prob'] >= 55) ✅ @elseif($aiRekom['prob'] < 45) ⚠️ @endif
                </span>
                <span class="pred-badge" style="font-size: 10px; background: rgba(168,85,247,0.12); color: var(--purple);">
                    {{ $prediction->risk_level == 'low' ? '🟢 Safe' : ($prediction->risk_level == 'medium' ? '🟡 Medium' : '🔴 Risky') }}
                </span>
                @if($prediction->xg_home || $prediction->xg_away)
                    <span style="font-size: 10px; color: var(--text-muted); background: rgba(255,255,255,0.04); padding: 3px 6px; border-radius: 4px;">
                        ⚽ xG: {{ number_format(($prediction->xg_home ?? 0) + ($prediction->xg_away ?? 0), 1) }}
                    </span>
                @endif
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(90px, 1fr)); gap: 6px;">
                @php
                    $picks = [
                        ['type' => '1x2', 'pick' => 'home', 'prob' => $prediction->home_win_prob, 'label' => 'Home', 'color' => '34,197,94', 'cssColor' => 'var(--accent)'],
                        ['type' => '1x2', 'pick' => 'draw', 'prob' => $prediction->draw_prob, 'label' => 'Draw', 'color' => '249,115,22', 'cssColor' => 'var(--orange)'],
                        ['type' => '1x2', 'pick' => 'away', 'prob' => $prediction->away_win_prob, 'label' => 'Away', 'color' => '59,130,246', 'cssColor' => 'var(--accent-2)'],
                        ['type' => 'over_under', 'pick' => 'over_25', 'prob' => $prediction->over_25_prob, 'label' => 'Over 2.5', 'color' => '168,85,247', 'cssColor' => 'var(--purple)'],
                        ['type' => 'btts', 'pick' => 'yes', 'prob' => $prediction->btts_prob, 'label' => 'BTTS', 'color' => '6,182,212', 'cssColor' => 'var(--cyan)'],
                    ];

                    // Determine which 1x2 pick is the best
                    $isBest1x2 = fn($pick) => $pick['type'] === '1x2' && $pick['pick'] === $best1x2;
                @endphp

                @foreach($picks as $pickData)
                    @php
                        $isBest = ($pickData['type'] === '1x2' && $pickData['pick'] === $best1x2)
                               || ($pickData['type'] === 'over_under' && $pickData['prob'] >= 55)
                               || ($pickData['type'] === 'btts' && $pickData['prob'] >= 55);
                        $isWeak = $pickData['prob'] < 35;
                        $isAiTop = ($pickData['type'] === $aiRekom['type'] && $pickData['pick'] === $aiRekom['pick']);
                    @endphp
                    <button type="button" class="pick-btn"
                            onclick="togglePick(this, {{ $prediction->id }}, '{{ $pickData['type'] }}', '{{ $pickData['pick'] }}', {{ $pickData['prob'] }})"
                            style="padding: 8px 6px; position: relative;
                                   background: rgba({{ $pickData['color'] }},{{ $isWeak ? '0.03' : '0.08' }});
                                   border: 1px solid rgba({{ $pickData['color'] }},{{ $isAiTop ? '0.5' : '0.15' }});
                                   border-radius: var(--radius-xs); cursor: pointer; text-align: center;
                                   color: var(--text-primary); font-family: inherit; transition: all 0.2s;
                                   {{ $isWeak ? 'opacity: 0.5;' : '' }}
                                   {{ $isAiTop ? 'box-shadow: 0 0 8px rgba(' . $pickData['color'] . ',0.2);' : '' }}">
                        @if($isAiTop)
                            <div style="position: absolute; top: -6px; right: -6px; width: 16px; height: 16px;
                                 background: {{ $pickData['cssColor'] }}; border-radius: 50%;
                                 display: flex; align-items: center; justify-content: center;
                                 font-size: 8px; color: white; border: 2px solid var(--bg-card);">⭐</div>
                        @endif
                        <div style="font-size: 10px; color: {{ $pickData['cssColor'] }};">{{ $pickData['label'] }}</div>
                        <div style="font-size: 15px; font-weight: 700;">{{ number_format($pickData['prob'], 0) }}%</div>
                        @if($isBest && $pickData['type'] === '1x2')
                            <div style="font-size: 8px; color: {{ $pickData['cssColor'] }}; margin-top: 1px;">BEST</div>
                        @endif
                    </button>
                @endforeach
            </div>
        </div>
    @endforeach
    </div>

    <!-- Parlay Slip -->
    <div class="parlay-slip-sticky">
        <!-- Risk Analysis Panel -->
        <div id="riskPanel" style="display: none; margin-bottom: 10px; padding: 10px 14px; border-radius: var(--radius-sm); background: rgba(255,255,255,0.02); border: 1px solid var(--border);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                <span style="font-size: 12px; font-weight: 700; color: var(--text-primary);">📊 Risk Analysis</span>
                <span id="riskBadge" style="font-size: 11px; padding: 2px 8px; border-radius: 4px; font-weight: 700;"></span>
            </div>
            <div id="riskWarnings" style="font-size: 11px; color: var(--text-secondary);"></div>
            <div id="riskRecommendation" style="font-size: 11px; margin-top: 6px; font-weight: 600;"></div>
        </div>

        <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
            <div>
                <div style="font-size: 15px; font-weight: 700;">🎰 Parlay Slip</div>
                <div style="font-size: 12px; color: var(--text-muted); margin-top: 3px;">
                    <span id="slipCount">0</span> picks •
                    Prob: <span id="slipProb" style="color: var(--accent); font-weight: 700;">0%</span> •
                    Odds: <span id="slipOdds" style="color: var(--yellow); font-weight: 700;">0.00</span> •
                    Avg Conf: <span id="slipConf" style="color: var(--cyan); font-weight: 700;">-</span>
                </div>
                <div style="font-size: 11px; color: var(--text-muted); margin-top: 2px;">
                    💰 100rb → <span id="slipPayout" style="color: var(--accent); font-weight: 700;">Rp0</span>
                </div>
            </div>
            <button type="submit" class="btn btn-primary" id="submitBtn" disabled>
                <i class="ri-check-double-line"></i> Buat Parlay
            </button>
        </div>
    </div>
</form>
@else
    <div class="card">
        <div class="empty-state">
            <i class="ri-stack-line"></i>
            <h3>Belum ada prediksi tersedia</h3>
            <p>Jalankan: <code>php artisan football:sync-fixtures --predict</code></p>
        </div>
    </div>
@endif

@push('scripts')
<script>
    let selections = {};

    function togglePick(btn, predId, betType, betPick, prob) {
        const key = predId + '_' + betType + '_' + betPick;

        // Remove ALL existing selections for same match (1 pick per match only)
        Object.keys(selections).forEach(k => {
            if (k.startsWith(predId + '_')) {
                delete selections[k];
                const oldBtn = document.querySelector(`[data-key="${k}"]`);
                if (oldBtn) {
                    oldBtn.style.boxShadow = 'none';
                    oldBtn.style.borderColor = '';
                    oldBtn.removeAttribute('data-key');
                }
            }
        });

        const card = document.getElementById('pred-' + predId);

        if (selections[key]) {
            // Deselect
            delete selections[key];
            btn.style.boxShadow = 'none';
            btn.removeAttribute('data-key');
            if (card) card.style.borderColor = 'var(--border)';
        } else {
            // Select
            selections[key] = { predId, betType, betPick, prob };
            btn.style.boxShadow = '0 0 0 2px var(--accent)';
            btn.style.borderColor = 'var(--accent)';
            btn.setAttribute('data-key', key);
            if (card) card.style.borderColor = 'var(--accent)';
        }

        updateSlip();
    }

    function updateSlip() {
        const unique = {};
        Object.values(selections).forEach(s => {
            unique[s.predId] = s;
        });

        const picks = Object.values(unique);
        const count = picks.length;

        // Update hidden inputs
        document.querySelectorAll('.sel-input').forEach(el => el.remove());
        picks.forEach((p, i) => {
            addHiddenInput(`selections[${i}][prediction_id]`, p.predId);
            addHiddenInput(`selections[${i}][bet_type]`, p.betType);
            addHiddenInput(`selections[${i}][bet_pick]`, p.betPick);
        });

        // Calculate
        let combinedProb = 1;
        let combinedOdds = 1;
        picks.forEach(p => {
            combinedProb *= (p.prob / 100);
            combinedOdds *= (100 / p.prob);
        });

        const probPercent = count > 0 ? (combinedProb * 100) : 0;
        const payout = Math.round(100000 * combinedOdds);

        document.getElementById('slipCount').textContent = count;
        document.getElementById('slipProb').textContent = probPercent.toFixed(1) + '%';
        document.getElementById('slipOdds').textContent = combinedOdds.toFixed(2);
        document.getElementById('slipPayout').textContent = 'Rp' + payout.toLocaleString('id-ID');
        document.getElementById('submitBtn').disabled = count < 2;

        // Phase 3: Smart Risk Analysis via AJAX
        const riskPanel = document.getElementById('riskPanel');

        if (count >= 2) {
            riskPanel.style.display = 'block';

            // Call server-side risk analysis
            const selPayload = picks.map(p => ({
                prediction_id: p.predId,
                bet_type: p.betType,
                bet_pick: p.betPick,
            }));

            fetch('{{ route("parlays.analyze-risk") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ selections: selPayload }),
            })
            .then(r => r.json())
            .then(data => {
                // Risk badge
                const badge = document.getElementById('riskBadge');
                const colors = { low: '#22c55e', medium: '#f59e0b', high: '#ef4444' };
                const labels = { low: '🟢 LOW', medium: '🟡 MEDIUM', high: '🔴 HIGH' };
                badge.textContent = labels[data.risk_level] || 'UNKNOWN';
                badge.style.background = (colors[data.risk_level] || '#6b7280') + '20';
                badge.style.color = colors[data.risk_level] || '#6b7280';
                riskPanel.style.borderColor = (colors[data.risk_level] || '#6b7280') + '40';

                // Warnings
                const warningsEl = document.getElementById('riskWarnings');
                if (data.warnings && data.warnings.length > 0) {
                    warningsEl.innerHTML = data.warnings.map(w =>
                        `<div style="margin-bottom: 3px; color: ${w.level === 'danger' ? 'var(--red)' : 'var(--yellow)'};">${w.message}</div>`
                    ).join('');
                } else {
                    warningsEl.innerHTML = '<div style="color: var(--accent);">✅ Tidak ada warning — looking good!</div>';
                }

                // Recommendation
                document.getElementById('riskRecommendation').textContent = data.recommendation || '';

                // Update avg confidence
                document.getElementById('slipConf').textContent = data.avg_confidence || '-';
            })
            .catch(() => {
                // Fallback: simple client-side risk
                const badge = document.getElementById('riskBadge');
                if (probPercent < 5) {
                    badge.textContent = '🔴 HIGH';
                    badge.style.background = 'rgba(239,68,68,0.2)';
                    badge.style.color = 'var(--red)';
                } else if (probPercent < 20) {
                    badge.textContent = '🟡 MEDIUM';
                    badge.style.background = 'rgba(245,158,11,0.2)';
                    badge.style.color = 'var(--yellow)';
                } else {
                    badge.textContent = '🟢 LOW';
                    badge.style.background = 'rgba(34,197,94,0.2)';
                    badge.style.color = 'var(--accent)';
                }
                document.getElementById('riskWarnings').innerHTML = '';
                document.getElementById('riskRecommendation').textContent = '';
            });
        } else {
            riskPanel.style.display = 'none';
        }
    }

    function addHiddenInput(name, value) {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = name;
        input.value = value;
        input.className = 'sel-input';
        document.getElementById('parlayForm').appendChild(input);
    }

    // --- Filters & Sort ---
    function applyFilters() {
        const search = document.getElementById('builderSearch').value.toLowerCase().trim();
        const league = document.getElementById('filterLeague').value.toLowerCase();
        const minConfidence = parseInt(document.getElementById('filterConfidence').value) || 0;

        let visible = 0;
        document.querySelectorAll('.builder-card').forEach(card => {
            const team = card.dataset.team;
            const cardLeague = card.dataset.league;
            const confidence = parseInt(card.dataset.confidence);

            const matchSearch = !search || team.includes(search);
            const matchLeague = !league || cardLeague.includes(league);
            const matchConf = confidence >= minConfidence;

            const show = matchSearch && matchLeague && matchConf;
            card.style.display = show ? '' : 'none';
            if (show) visible++;
        });

        document.getElementById('visibleCount').textContent = visible;
    }

    function sortCards() {
        const sortBy = document.getElementById('sortBy').value;
        const container = document.getElementById('matchCardsContainer');
        const cards = Array.from(container.querySelectorAll('.builder-card'));

        cards.sort((a, b) => {
            if (sortBy === 'confidence') {
                return parseInt(b.dataset.confidence) - parseInt(a.dataset.confidence);
            } else if (sortBy === 'time') {
                return parseInt(a.dataset.time) - parseInt(b.dataset.time);
            } else if (sortBy === 'league') {
                return a.dataset.league.localeCompare(b.dataset.league);
            }
            return 0;
        });

        cards.forEach(card => container.appendChild(card));
    }
</script>
@endpush
@endsection

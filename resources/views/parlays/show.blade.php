@extends('layouts.app')
@section('title', $parlay->name ?? 'Parlay Detail')

@section('content')
<div class="page-header">
    <div style="display: flex; align-items: center; justify-content: space-between;">
        <div>
            <h1>{{ $parlay->name ?? 'Parlay #' . $parlay->id }}</h1>
            <p>{{ $parlay->created_at->format('d M Y H:i') }} • {{ $parlay->legs_count }} legs</p>
        </div>
        <span class="pred-badge {{ $parlay->status === 'won' ? 'green' : ($parlay->status === 'lost' ? 'red' : 'yellow') }}" style="font-size: 14px; padding: 6px 14px;">
            {{ strtoupper($parlay->status) }}
        </span>
    </div>
</div>

<!-- Parlay Stats -->
<div class="stats-grid" style="grid-template-columns: repeat(4, 1fr);">
    <div class="stat-card green">
        <div class="stat-icon"><i class="ri-percent-line"></i></div>
        <div class="stat-value">{{ number_format($parlay->total_probability, 1) }}%</div>
        <div class="stat-label">Total Probability</div>
    </div>
    <div class="stat-card blue">
        <div class="stat-icon"><i class="ri-exchange-funds-line"></i></div>
        <div class="stat-value">{{ number_format($parlay->combined_odds, 2) }}</div>
        <div class="stat-label">Combined Odds</div>
    </div>
    <div class="stat-card orange">
        <div class="stat-icon"><i class="ri-star-line"></i></div>
        <div class="stat-value">{{ $parlay->confidence }}/5</div>
        <div class="stat-label">Confidence</div>
    </div>
    <div class="stat-card {{ $parlay->risk_level === 'low' ? 'green' : ($parlay->risk_level === 'medium' ? 'orange' : 'red') }}">
        <div class="stat-icon"><i class="ri-shield-line"></i></div>
        <div class="stat-value">{{ ucfirst($parlay->risk_level) }}</div>
        <div class="stat-label">Risk Level</div>
    </div>
</div>

<!-- Phase 4: Betting Simulation -->
<div class="card slide-up" style="margin-bottom: 20px; border: 1px solid rgba(34,197,94,0.15); position: relative; overflow: hidden;">
    <div style="position: absolute; top: 0; left: 0; right: 0; height: 3px; background: var(--gradient-1);"></div>
    <div class="card-header" style="margin-top: 4px;">
        <span class="card-title">💰 Betting Simulator</span>
        <span style="font-size: 11px; color: var(--text-muted);">Hitung potensi profit</span>
    </div>

    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
        <!-- Stake Input -->
        <div>
            <label style="font-size: 12px; color: var(--text-muted); display: block; margin-bottom: 6px;">💵 Nominal Taruhan</label>
            <div style="display: flex; gap: 6px; flex-wrap: wrap; margin-bottom: 10px;">
                @foreach([50000, 100000, 250000, 500000, 1000000] as $amount)
                    <button type="button" onclick="setStake({{ $amount }})"
                        class="btn btn-secondary btn-sm" style="font-size: 11px; padding: 4px 10px;"
                        data-amount="{{ $amount }}">
                        {{ number_format($amount / 1000) }}rb
                    </button>
                @endforeach
            </div>
            <div style="position: relative;">
                <span style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); font-size: 13px; color: var(--text-muted); font-weight: 600;">Rp</span>
                <input type="number" id="stakeInput" value="100000" min="10000" step="10000"
                       class="form-input" style="padding-left: 35px; font-weight: 700; font-size: 16px;"
                       oninput="updateSimulation()">
            </div>
        </div>

        <!-- Results -->
        <div>
            <div style="background: rgba(255,255,255,0.03); border-radius: var(--radius-sm); padding: 14px;">
                <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                    <span style="font-size: 12px; color: var(--text-muted);">Combined Odds</span>
                    <span style="font-size: 14px; font-weight: 700; color: var(--yellow);" id="simOdds">{{ number_format($parlay->combined_odds, 2) }}x</span>
                </div>
                <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                    <span style="font-size: 12px; color: var(--text-muted);">Potensi Menang</span>
                    <span style="font-size: 18px; font-weight: 900; color: var(--accent);" id="simPayout">Rp0</span>
                </div>
                <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                    <span style="font-size: 12px; color: var(--text-muted);">Profit</span>
                    <span style="font-size: 14px; font-weight: 700; color: var(--accent);" id="simProfit">Rp0</span>
                </div>
                <div style="display: flex; justify-content: space-between;">
                    <span style="font-size: 12px; color: var(--text-muted);">ROI</span>
                    <span style="font-size: 14px; font-weight: 700; color: var(--cyan);" id="simRoi">0%</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Probability vs Payoff bar -->
    <div style="margin-top: 14px; padding: 12px; background: rgba(255,255,255,0.02); border-radius: var(--radius-sm);">
        <div style="display: flex; justify-content: space-between; font-size: 11px; color: var(--text-muted); margin-bottom: 6px;">
            <span>Win Probability</span>
            <span>{{ number_format($parlay->total_probability, 1) }}%</span>
        </div>
        <div style="height: 6px; background: rgba(255,255,255,0.06); border-radius: 3px; overflow: hidden; margin-bottom: 10px;">
            <div style="width: {{ min(100, $parlay->total_probability) }}%; height: 100%; background: var(--accent); border-radius: 3px;"></div>
        </div>
        <div style="font-size: 11px; color: var(--text-muted);">
            📊 Expected Value: <span id="simEv" style="font-weight: 700; color: var(--text-primary);">Rp0</span>
            <span style="margin-left: 8px; font-size: 10px;">
                (Prob × Payout − Stake)
            </span>
        </div>
    </div>
</div>

<!-- Parlay Items -->
<div class="card">
    <div class="card-header">
        <span class="card-title">📋 Detail Parlay — {{ $parlay->legs_won }}/{{ $parlay->legs_count }} Won</span>
    </div>

    @foreach($parlay->items as $idx => $item)
        @php $fix = $item->fixture; $pred = $item->prediction; @endphp
        <div style="display: flex; align-items: center; justify-content: space-between; padding: 14px 0; border-bottom: 1px solid var(--border);">
            <div style="display: flex; align-items: center; gap: 12px; flex: 1;">
                <!-- Status + Number -->
                <div style="position: relative;">
                    <div style="width: 32px; height: 32px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 14px;
                        {{ $item->status === 'won' ? 'background: rgba(34,197,94,0.15); color: var(--accent);' : ($item->status === 'lost' ? 'background: rgba(239,68,68,0.15); color: var(--red);' : 'background: rgba(249,115,22,0.15); color: var(--yellow);') }}">
                        @if($item->status === 'won') ✓ @elseif($item->status === 'lost') ✗ @else ⏳ @endif
                    </div>
                    <span style="position: absolute; top: -4px; right: -4px; width: 14px; height: 14px; font-size: 8px;
                         background: var(--bg-card); border-radius: 50%; display: flex; align-items: center; justify-content: center;
                         color: var(--text-muted); border: 1px solid var(--border);">{{ $idx + 1 }}</span>
                </div>
                <div>
                    <a href="{{ route('fixtures.show', $fix) }}" style="font-size: 14px; font-weight: 700; color: var(--text-primary); text-decoration: none;">
                        {{ $fix->homeTeam->name ?? '' }} vs {{ $fix->awayTeam->name ?? '' }}
                    </a>
                    <div style="display: flex; align-items: center; gap: 6px; margin-top: 3px;">
                        <span style="font-size: 11px; color: var(--text-muted);">
                            {{ $fix->league->name ?? '' }} • {{ $fix->match_date ? $fix->match_date->format('d/m H:i') : '' }}
                        </span>
                        @if($fix->status === 'FT')
                            <span style="font-size: 12px; font-weight: 700; color: var(--text-primary);">{{ $fix->home_goals }}-{{ $fix->away_goals }}</span>
                        @endif
                        @if($pred && $pred->confidence_score)
                            <span style="width: 18px; height: 18px; display: inline-flex; align-items: center; justify-content: center;
                                 font-size: 9px; font-weight: 800; color: {{ $pred->confidence_color }}; background: {{ $pred->confidence_color }}20; border-radius: 3px;">
                                {{ $pred->confidence_grade }}
                            </span>
                        @endif
                    </div>
                </div>
            </div>
            <div style="text-align: right;">
                @php
                    $label = match($item->bet_type) {
                        '1x2' => match($item->bet_pick) {
                            'home' => 'Home Win', 'draw' => 'Draw', 'away' => 'Away Win', default => $item->bet_pick
                        },
                        'over_under' => match($item->bet_pick) {
                            'over_25' => 'Over 2.5', 'under_25' => 'Under 2.5',
                            'over_15' => 'Over 1.5', 'under_15' => 'Under 1.5',
                            'over_35' => 'Over 3.5', 'under_35' => 'Under 3.5',
                            default => $item->bet_pick
                        },
                        'btts' => $item->bet_pick === 'yes' ? 'BTTS Yes' : 'BTTS No',
                        default => $item->bet_pick,
                    };
                @endphp
                <span class="pred-badge {{ $item->status === 'won' ? 'green' : ($item->status === 'lost' ? 'red' : 'yellow') }}">
                    {{ $label }}
                </span>
                <div style="font-size: 12px; color: var(--text-secondary); margin-top: 4px;">
                    {{ number_format($item->probability, 1) }}% • {{ number_format($item->odds, 2) }}x
                </div>
            </div>
        </div>
    @endforeach
</div>

<div style="display: flex; gap: 12px; margin-top: 20px; justify-content: center;">
    <a href="{{ route('parlays.index') }}" class="btn btn-secondary">
        <i class="ri-arrow-left-line"></i> Kembali
    </a>
    <form action="{{ route('parlays.destroy', $parlay) }}" method="POST" onsubmit="return confirm('Hapus parlay ini?')">
        @csrf @method('DELETE')
        <button type="submit" class="btn btn-danger">
            <i class="ri-delete-bin-line"></i> Hapus
        </button>
    </form>
</div>

@push('scripts')
<script>
    const combinedOdds = {{ $parlay->combined_odds }};
    const winProb = {{ $parlay->total_probability }};

    function setStake(amount) {
        document.getElementById('stakeInput').value = amount;
        updateSimulation();
    }

    function updateSimulation() {
        const stake = parseInt(document.getElementById('stakeInput').value) || 0;
        const payout = Math.round(stake * combinedOdds);
        const profit = payout - stake;
        const roi = stake > 0 ? ((profit / stake) * 100) : 0;
        const ev = Math.round((winProb / 100) * payout - stake);

        document.getElementById('simOdds').textContent = combinedOdds.toFixed(2) + 'x';
        document.getElementById('simPayout').textContent = 'Rp' + payout.toLocaleString('id-ID');
        document.getElementById('simProfit').textContent = 'Rp' + profit.toLocaleString('id-ID');
        document.getElementById('simRoi').textContent = roi.toFixed(0) + '%';
        document.getElementById('simEv').textContent = (ev >= 0 ? '+' : '') + 'Rp' + ev.toLocaleString('id-ID');
        document.getElementById('simEv').style.color = ev >= 0 ? 'var(--accent)' : 'var(--red)';
    }

    // Initialize
    updateSimulation();
</script>
@endpush
@endsection

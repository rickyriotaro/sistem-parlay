@php
    $prediction = $fixture->prediction;
    $isFinished = $fixture->status === 'FT';
    $isLive = in_array($fixture->status, ['1H', '2H', 'HT', 'ET', 'P']);
    $isUpcoming = $fixture->status === 'NS';
@endphp

<a href="{{ route('fixtures.show', $fixture) }}" class="match-card">
    <div class="match-league">
        @if($fixture->league && $fixture->league->logo)
            <img src="{{ $fixture->league->logo }}" alt="{{ $fixture->league->name }}">
        @endif
        <span>{{ $fixture->league->name ?? '' }} {{ $fixture->round ? '• ' . $fixture->round : '' }}</span>

        @if($isLive)
            <span class="status-badge live">🔴 LIVE {{ $fixture->elapsed }}'</span>
        @elseif($isFinished)
            <span class="status-badge ft">FT</span>
        @endif
    </div>

    <div class="match-teams">
        <div class="match-team">
            @if($fixture->homeTeam && $fixture->homeTeam->logo)
                <img src="{{ $fixture->homeTeam->logo }}" alt="{{ $fixture->homeTeam->name }}" loading="lazy">
            @endif
            <span class="team-name">{{ $fixture->homeTeam->name ?? 'TBD' }}</span>
        </div>

        <div>
            @if($isFinished || $isLive)
                <div class="match-score">
                    <span>{{ $fixture->home_goals }}</span>
                    <span class="match-vs">-</span>
                    <span>{{ $fixture->away_goals }}</span>
                </div>
            @else
                <div class="match-time">{{ $fixture->match_date ? $fixture->match_date->format('H:i') : '-' }}</div>
            @endif
        </div>

        <div class="match-team away">
            @if($fixture->awayTeam && $fixture->awayTeam->logo)
                <img src="{{ $fixture->awayTeam->logo }}" alt="{{ $fixture->awayTeam->name }}" loading="lazy">
            @endif
            <span class="team-name">{{ $fixture->awayTeam->name ?? 'TBD' }}</span>
        </div>
    </div>

    @if($prediction && $isUpcoming)
        <div class="prob-bar">
            <div class="home-bar" style="width: {{ $prediction->home_win_prob }}%"></div>
            <div class="draw-bar" style="width: {{ $prediction->draw_prob }}%"></div>
            <div class="away-bar" style="width: {{ $prediction->away_win_prob }}%"></div>
        </div>
        <div class="prob-labels">
            <span class="home">{{ number_format($prediction->home_win_prob, 0) }}%</span>
            <span class="draw">{{ number_format($prediction->draw_prob, 0) }}%</span>
            <span class="away">{{ number_format($prediction->away_win_prob, 0) }}%</span>
        </div>

        <div class="match-meta">
            <div>
                @php
                    $outcomeClass = match($prediction->predicted_outcome) {
                        'HOME' => 'home',
                        'DRAW' => 'draw',
                        'AWAY' => 'away',
                        default => ''
                    };
                    $outcomeLabel = match($prediction->predicted_outcome) {
                        'HOME' => $fixture->homeTeam->name ?? 'Home',
                        'DRAW' => 'Draw',
                        'AWAY' => $fixture->awayTeam->name ?? 'Away',
                        default => '-'
                    };
                @endphp
                <span class="pred-badge {{ $outcomeClass }}">
                    <i class="ri-focus-2-line"></i> {{ $outcomeLabel }}
                </span>
                @if($prediction->predicted_score)
                    <span style="font-size: 11px; color: var(--text-muted); margin-left: 4px;">{{ $prediction->predicted_score }}</span>
                @endif
            </div>
            <div style="display: flex; align-items: center; gap: 6px;">
                {{-- Confidence Grade --}}
                @if($prediction->confidence_score)
                    <span style="display: inline-flex; align-items: center; justify-content: center; width: 24px; height: 24px;
                        background: {{ $prediction->confidence_color }}20; color: {{ $prediction->confidence_color }};
                        font-size: 11px; font-weight: 800; border-radius: 4px; border: 1px solid {{ $prediction->confidence_color }}40;">
                        {{ $prediction->confidence_grade }}
                    </span>
                @endif
                {{-- xG --}}
                @if($prediction->xg_home !== null)
                    <span style="font-size: 10px; color: var(--cyan); background: rgba(6,182,212,0.1); padding: 2px 6px; border-radius: 4px;">
                        xG {{ number_format($prediction->xg_home, 1) }}-{{ number_format($prediction->xg_away, 1) }}
                    </span>
                @endif
                {{-- Risk badge --}}
                <span class="pred-badge {{ $prediction->risk_level === 'low' ? 'green' : ($prediction->risk_level === 'medium' ? 'yellow' : 'red') }}"
                      style="font-size: 10px; padding: 1px 6px;">
                    {{ ucfirst($prediction->risk_level) }}
                </span>
            </div>
        </div>
    @elseif($isFinished && $prediction)
        <div class="match-meta">
            <span class="pred-badge {{ $prediction->is_correct ? 'green' : 'red' }}">
                <i class="ri-{{ $prediction->is_correct ? 'check' : 'close' }}-line"></i>
                Prediksi: {{ $prediction->predicted_outcome }}
                {{ $prediction->is_correct ? '✓' : '✗' }}
            </span>
        </div>
    @endif
</a>

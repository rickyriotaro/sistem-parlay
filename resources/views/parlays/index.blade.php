@extends('layouts.app')
@section('title', 'Parlay Saya')

@section('content')
<div class="page-header" style="display: flex; align-items: center; justify-content: space-between;">
    <div>
        <h1>🎰 Parlay Saya</h1>
        <p>Daftar semua parlay yang sudah dibuat</p>
    </div>
    <a href="{{ route('parlays.create') }}" class="btn btn-primary">
        <i class="ri-add-line"></i> Buat Parlay
    </a>
</div>

@if($parlays->count() > 0)
    @foreach($parlays as $parlay)
        <a href="{{ route('parlays.show', $parlay) }}" class="match-card" style="margin-bottom: 12px;">
            <div style="display: flex; align-items: center; justify-content: space-between;">
                <div>
                    <div style="font-size: 16px; font-weight: 700;">{{ $parlay->name ?? 'Parlay #' . $parlay->id }}</div>
                    <div style="font-size: 12px; color: var(--text-muted); margin-top: 4px;">
                        {{ $parlay->created_at->format('d/m/Y H:i') }}
                        • {{ $parlay->legs_count }} legs
                        •
                        @if($parlay->type !== 'custom')
                            <span style="color: var(--accent);">{{ ucfirst(str_replace('recommended_', '', $parlay->type)) }}</span>
                        @else
                            Custom
                        @endif
                    </div>
                </div>
                <div style="text-align: right;">
                    <span class="pred-badge {{ $parlay->status === 'won' ? 'green' : ($parlay->status === 'lost' ? 'red' : 'yellow') }}">
                        {{ strtoupper($parlay->status) }}
                    </span>
                    <div style="font-size: 13px; color: var(--text-secondary); margin-top: 4px;">
                        Odds: {{ number_format($parlay->combined_odds, 2) }} • {{ number_format($parlay->total_probability, 1) }}%
                    </div>
                </div>
            </div>
            <div style="margin-top: 10px;">
                <div class="risk-meter">
                    <span style="font-size: 11px; color: var(--text-muted);">Risk:</span>
                    <div class="risk-bar"><div class="risk-fill {{ $parlay->risk_level }}"></div></div>
                    <span style="font-size: 11px; font-weight: 600; color: {{ $parlay->risk_color }};">{{ ucfirst($parlay->risk_level) }}</span>
                </div>
            </div>
        </a>
    @endforeach

    <div class="pagination">
        {{ $parlays->links() }}
    </div>
@else
    <div class="card">
        <div class="empty-state">
            <i class="ri-stack-line"></i>
            <h3>Belum ada parlay</h3>
            <p>Buat parlay pertama kamu!</p>
            <a href="{{ route('parlays.create') }}" class="btn btn-primary" style="margin-top: 16px;">
                <i class="ri-add-line"></i> Buat Parlay
            </a>
        </div>
    </div>
@endif
@endsection

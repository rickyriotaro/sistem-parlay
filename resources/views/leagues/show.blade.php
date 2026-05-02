@extends('layouts.app')
@section('title', $league->name)

@section('content')
<div class="page-header" style="display: flex; align-items: center; gap: 16px;">
    @if($league->logo)
        <img src="{{ $league->logo }}" style="width: 56px; height: 56px; object-fit: contain;">
    @endif
    <div>
        <h1>{{ $league->name }}</h1>
        <p style="display: flex; align-items: center; gap: 6px;">
            @if($league->country_flag)
                <img src="{{ $league->country_flag }}" style="width: 18px; height: 13px;">
            @endif
            {{ $league->country ?? 'International' }}
            @if($league->current_season) • Season {{ $league->current_season }} @endif
        </p>
    </div>
</div>

<!-- Standings -->
@if($standings->count() > 0)
<div class="card slide-up" style="margin-bottom: 24px;">
    <div class="card-header">
        <span class="card-title">📊 Klasemen</span>
    </div>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Tim</th>
                    <th>Main</th>
                    <th>M</th>
                    <th>S</th>
                    <th>K</th>
                    <th>GM</th>
                    <th>GK</th>
                    <th>SG</th>
                    <th>Poin</th>
                    <th>Form</th>
                </tr>
            </thead>
            <tbody>
                @foreach($standings as $standing)
                    <tr>
                        <td style="font-weight: 700; color: {{ $standing->rank <= 4 ? 'var(--accent)' : ($standing->rank >= $standings->count() - 2 ? 'var(--red)' : 'var(--text-primary)') }};">
                            {{ $standing->rank }}
                        </td>
                        <td>
                            <div style="display: flex; align-items: center; gap: 8px;">
                                @if($standing->team && $standing->team->logo)
                                    <img src="{{ $standing->team->logo }}" style="width: 22px; height: 22px;" loading="lazy">
                                @endif
                                <span style="font-weight: 600;">{{ $standing->team->name ?? '' }}</span>
                            </div>
                        </td>
                        <td>{{ $standing->played }}</td>
                        <td style="color: var(--accent);">{{ $standing->win }}</td>
                        <td style="color: var(--orange);">{{ $standing->draw }}</td>
                        <td style="color: var(--red);">{{ $standing->lose }}</td>
                        <td>{{ $standing->goals_for }}</td>
                        <td>{{ $standing->goals_against }}</td>
                        <td style="font-weight: 600; color: {{ $standing->goal_diff >= 0 ? 'var(--accent)' : 'var(--red)' }};">
                            {{ $standing->goal_diff >= 0 ? '+' : '' }}{{ $standing->goal_diff }}
                        </td>
                        <td style="font-weight: 800; font-size: 16px;">{{ $standing->points }}</td>
                        <td>
                            @if($standing->form)
                                <div class="form-guide">
                                    @foreach(str_split($standing->form) as $f)
                                        <span class="form-dot {{ $f }}">{{ $f }}</span>
                                    @endforeach
                                </div>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

<div class="grid-2">
    <!-- Upcoming -->
    <div>
        <div class="section-title"><h2>📅 Mendatang</h2></div>
        @forelse($upcomingFixtures as $fixture)
            @include('components.match-card', ['fixture' => $fixture])
            <div style="margin-bottom: 10px;"></div>
        @empty
            <div class="card"><div class="empty-state"><p>Tidak ada jadwal mendatang</p></div></div>
        @endforelse
    </div>

    <!-- Recent Results -->
    <div>
        <div class="section-title"><h2>📊 Hasil Terbaru</h2></div>
        @forelse($recentResults as $fixture)
            @include('components.match-card', ['fixture' => $fixture])
            <div style="margin-bottom: 10px;"></div>
        @empty
            <div class="card"><div class="empty-state"><p>Belum ada hasil</p></div></div>
        @endforelse
    </div>
</div>
@endsection

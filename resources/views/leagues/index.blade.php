@extends('layouts.app')
@section('title', 'Liga')

@section('content')
<div class="page-header">
    <h1>🏆 Liga & Kompetisi</h1>
    <p>Browse semua liga aktif — pria & wanita di seluruh dunia</p>
</div>

<!-- Search & Filter -->
<div style="display: flex; gap: 12px; margin-bottom: 24px; flex-wrap: wrap;">
    <form action="{{ route('leagues.index') }}" method="GET" style="display: flex; gap: 10px; flex: 1; min-width: 200px;">
        <input type="text" name="search" placeholder="Cari liga..." value="{{ request('search') }}"
               class="form-input" style="flex: 1;">
        <button type="submit" class="btn btn-primary btn-sm"><i class="ri-search-line"></i></button>
    </form>
</div>

<div class="tabs">
    <a href="{{ route('leagues.index') }}" class="tab {{ !request('country') ? 'active' : '' }}">Semua</a>
    @foreach($countries as $country)
        <a href="{{ route('leagues.index', ['country' => $country]) }}"
           class="tab {{ request('country') === $country ? 'active' : '' }}">
            {{ $country }}
        </a>
    @endforeach
</div>

@if($leagues->count() > 0)
    <div class="grid-auto">
        @foreach($leagues as $league)
            <a href="{{ route('leagues.show', $league) }}" class="match-card" style="display: flex; align-items: center; gap: 16px;">
                @if($league->logo)
                    <img src="{{ $league->logo }}" style="width: 48px; height: 48px; object-fit: contain;" loading="lazy">
                @else
                    <div style="width: 48px; height: 48px; background: var(--accent-glow); border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 24px;">🏆</div>
                @endif
                <div>
                    <div style="font-size: 16px; font-weight: 700;">{{ $league->name }}</div>
                    <div style="font-size: 13px; color: var(--text-muted); display: flex; align-items: center; gap: 6px;">
                        @if($league->country_flag)
                            <img src="{{ $league->country_flag }}" style="width: 16px; height: 12px;">
                        @endif
                        {{ $league->country ?? 'International' }}
                        @if($league->current_season)
                            <span>• Season {{ $league->current_season }}</span>
                        @endif
                    </div>
                    <div style="font-size: 11px; color: var(--text-muted); margin-top: 2px;">
                        {{ ucfirst($league->type ?? 'league') }}
                    </div>
                </div>
            </a>
        @endforeach
    </div>
@else
    <div class="card">
        <div class="empty-state">
            <i class="ri-trophy-line"></i>
            <h3>Belum ada liga</h3>
            <p>Jalankan: <code>php artisan football:sync-leagues</code></p>
        </div>
    </div>
@endif
@endsection

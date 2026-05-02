<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — Sistem Parley</title>
    <meta name="description" content="Sistem Prediksi Parley Bola — Analisis dan prediksi pertandingan sepakbola dengan algoritma Poisson, ELO Rating, dan Form Analysis">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@4.1.0/fonts/remixicon.css" rel="stylesheet">
    <style>
        :root {
            --bg-primary: #0a0e1a;
            --bg-secondary: #111827;
            --bg-card: #1a1f35;
            --bg-card-hover: #222845;
            --bg-glass: rgba(26, 31, 53, 0.8);
            --border: rgba(255,255,255,0.06);
            --border-accent: rgba(34, 197, 94, 0.3);
            --text-primary: #f1f5f9;
            --text-secondary: #94a3b8;
            --text-muted: #64748b;
            --accent: #22c55e;
            --accent-glow: rgba(34, 197, 94, 0.15);
            --accent-2: #3b82f6;
            --accent-2-glow: rgba(59, 130, 246, 0.15);
            --red: #ef4444;
            --yellow: #f59e0b;
            --orange: #f97316;
            --purple: #a855f7;
            --cyan: #06b6d4;
            --pink: #ec4899;
            --gradient-1: linear-gradient(135deg, #22c55e, #059669);
            --gradient-2: linear-gradient(135deg, #3b82f6, #6366f1);
            --gradient-3: linear-gradient(135deg, #f59e0b, #f97316);
            --gradient-4: linear-gradient(135deg, #ef4444, #dc2626);
            --gradient-dark: linear-gradient(180deg, #0a0e1a, #111827);
            --shadow: 0 4px 24px rgba(0,0,0,0.3);
            --shadow-accent: 0 4px 24px rgba(34, 197, 94, 0.15);
            --radius: 16px;
            --radius-sm: 10px;
            --radius-xs: 6px;
            --nav-height: 70px;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Inter', -apple-system, sans-serif;
            background: var(--bg-primary);
            color: var(--text-primary);
            min-height: 100vh;
            -webkit-font-smoothing: antialiased;
        }

        /* Scrollbar */
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: var(--bg-primary); }
        ::-webkit-scrollbar-thumb { background: var(--text-muted); border-radius: 3px; }
        ::-webkit-scrollbar-thumb:hover { background: var(--text-secondary); }

        /* Navigation */
        .nav {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: var(--nav-height);
            background: rgba(10, 14, 26, 0.92);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid var(--border);
            z-index: 100;
            display: flex;
            align-items: center;
            padding: 0 24px;
        }

        .nav-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            margin-right: 40px;
        }

        .nav-brand .logo {
            width: 42px;
            height: 42px;
            background: var(--gradient-1);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            box-shadow: var(--shadow-accent);
        }

        .nav-brand span {
            font-size: 20px;
            font-weight: 800;
            background: var(--gradient-1);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            letter-spacing: -0.5px;
        }

        .nav-links {
            display: flex;
            gap: 4px;
            list-style: none;
            flex: 1;
        }

        .nav-links a {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 10px 18px;
            color: var(--text-secondary);
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            border-radius: var(--radius-sm);
            transition: all 0.2s;
        }

        .nav-links a:hover {
            color: var(--text-primary);
            background: rgba(255,255,255,0.05);
        }

        .nav-links a.active {
            color: var(--accent);
            background: var(--accent-glow);
        }

        .nav-links a i {
            font-size: 18px;
        }

        /* Mobile nav toggle */
        .nav-toggle {
            display: none;
            background: none;
            border: none;
            color: var(--text-primary);
            font-size: 24px;
            cursor: pointer;
            padding: 8px;
        }

        /* Main Content */
        .main {
            margin-top: var(--nav-height);
            padding: 28px 24px;
            max-width: 1400px;
            margin-left: auto;
            margin-right: auto;
        }

        /* Page Header */
        .page-header {
            margin-bottom: 28px;
        }

        .page-header h1 {
            font-size: 28px;
            font-weight: 800;
            letter-spacing: -0.5px;
            margin-bottom: 6px;
        }

        .page-header p {
            color: var(--text-secondary);
            font-size: 15px;
        }

        /* Cards */
        .card {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 24px;
            transition: all 0.3s ease;
        }

        .card:hover {
            border-color: var(--border-accent);
            box-shadow: var(--shadow);
        }

        .card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
        }

        .card-title {
            font-size: 16px;
            font-weight: 700;
        }

        /* Stat Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 16px;
            margin-bottom: 28px;
        }

        .stat-card {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 22px;
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
        }

        .stat-card.green::before { background: var(--gradient-1); }
        .stat-card.blue::before { background: var(--gradient-2); }
        .stat-card.orange::before { background: var(--gradient-3); }
        .stat-card.red::before { background: var(--gradient-4); }

        .stat-card .stat-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            margin-bottom: 14px;
        }

        .stat-card.green .stat-icon { background: var(--accent-glow); color: var(--accent); }
        .stat-card.blue .stat-icon { background: var(--accent-2-glow); color: var(--accent-2); }
        .stat-card.orange .stat-icon { background: rgba(249, 115, 22, 0.15); color: var(--orange); }
        .stat-card.red .stat-icon { background: rgba(239, 68, 68, 0.15); color: var(--red); }

        .stat-card .stat-value {
            font-size: 30px;
            font-weight: 800;
            letter-spacing: -1px;
            margin-bottom: 4px;
        }

        .stat-card .stat-label {
            color: var(--text-secondary);
            font-size: 13px;
            font-weight: 500;
        }

        /* Grid Layouts */
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .grid-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; }
        .grid-auto { display: grid; grid-template-columns: repeat(auto-fill, minmax(340px, 1fr)); gap: 20px; }

        /* Match Card */
        .match-card {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 18px 20px;
            transition: all 0.3s ease;
            text-decoration: none;
            color: inherit;
            display: block;
        }

        .match-card:hover {
            border-color: var(--border-accent);
            transform: translateY(-2px);
            box-shadow: var(--shadow);
        }

        .match-league {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 14px;
            font-size: 12px;
            color: var(--text-muted);
            font-weight: 500;
        }

        .match-league img {
            width: 16px;
            height: 16px;
            border-radius: 2px;
        }

        .match-teams {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 12px;
        }

        .match-team {
            display: flex;
            align-items: center;
            gap: 10px;
            flex: 1;
        }

        .match-team.away {
            flex-direction: row-reverse;
            text-align: right;
        }

        .match-team img {
            width: 32px;
            height: 32px;
            object-fit: contain;
        }

        .match-team .team-name {
            font-size: 14px;
            font-weight: 600;
            line-height: 1.3;
        }

        .match-score {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 22px;
            font-weight: 800;
            min-width: 80px;
            justify-content: center;
        }

        .match-vs {
            font-size: 13px;
            color: var(--text-muted);
            font-weight: 600;
        }

        .match-time {
            text-align: center;
            font-size: 15px;
            font-weight: 700;
            color: var(--accent);
        }

        .match-meta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-top: 12px;
            border-top: 1px solid var(--border);
        }

        .match-date {
            font-size: 12px;
            color: var(--text-muted);
        }

        /* Prediction Badge */
        .pred-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
        }

        .pred-badge.home { background: rgba(34, 197, 94, 0.15); color: var(--accent); }
        .pred-badge.draw { background: rgba(249, 115, 22, 0.15); color: var(--orange); }
        .pred-badge.away { background: rgba(59, 130, 246, 0.15); color: var(--accent-2); }
        .pred-badge.green { background: rgba(34, 197, 94, 0.15); color: var(--accent); }
        .pred-badge.yellow { background: rgba(249, 115, 22, 0.15); color: var(--yellow); }
        .pred-badge.red { background: rgba(239, 68, 68, 0.15); color: var(--red); }

        .confidence-stars {
            color: var(--yellow);
            font-size: 12px;
            letter-spacing: -1px;
        }

        /* Probability Bar */
        .prob-bar {
            display: flex;
            height: 6px;
            border-radius: 3px;
            overflow: hidden;
            gap: 2px;
        }

        .prob-bar .home-bar { background: var(--accent); border-radius: 3px; }
        .prob-bar .draw-bar { background: var(--orange); border-radius: 3px; }
        .prob-bar .away-bar { background: var(--accent-2); border-radius: 3px; }

        .prob-labels {
            display: flex;
            justify-content: space-between;
            font-size: 11px;
            font-weight: 600;
            margin-top: 6px;
        }

        .prob-labels .home { color: var(--accent); }
        .prob-labels .draw { color: var(--orange); }
        .prob-labels .away { color: var(--accent-2); }

        /* Tables */
        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            text-align: left;
            padding: 12px 14px;
            font-size: 12px;
            font-weight: 600;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 1px solid var(--border);
        }

        td {
            padding: 12px 14px;
            font-size: 14px;
            border-bottom: 1px solid var(--border);
        }

        tr:hover td {
            background: rgba(255,255,255,0.02);
        }

        /* Forms */
        .form-group {
            margin-bottom: 16px;
        }

        .form-label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: var(--text-secondary);
            margin-bottom: 6px;
        }

        .form-input, .form-select {
            width: 100%;
            padding: 10px 14px;
            background: var(--bg-secondary);
            border: 1px solid var(--border);
            border-radius: var(--radius-xs);
            color: var(--text-primary);
            font-size: 14px;
            font-family: inherit;
            outline: none;
            transition: border-color 0.2s;
        }

        .form-input:focus, .form-select:focus {
            border-color: var(--accent);
        }

        /* Buttons */
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            font-size: 14px;
            font-weight: 600;
            border: none;
            border-radius: var(--radius-sm);
            cursor: pointer;
            text-decoration: none;
            transition: all 0.2s;
            font-family: inherit;
        }

        .btn-primary {
            background: var(--gradient-1);
            color: white;
            box-shadow: var(--shadow-accent);
        }

        .btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 30px rgba(34, 197, 94, 0.3);
        }

        .btn-secondary {
            background: rgba(255,255,255,0.06);
            color: var(--text-primary);
            border: 1px solid var(--border);
        }

        .btn-secondary:hover {
            background: rgba(255,255,255,0.1);
        }

        .btn-danger {
            background: rgba(239, 68, 68, 0.15);
            color: var(--red);
        }

        .btn-sm {
            padding: 6px 12px;
            font-size: 12px;
        }

        /* Section Title */
        .section-title {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 18px;
        }

        .section-title h2 {
            font-size: 18px;
            font-weight: 700;
        }

        .section-title a {
            color: var(--accent);
            font-size: 13px;
            text-decoration: none;
            font-weight: 600;
        }

        /* Status Badges */
        .status-badge {
            display: inline-flex;
            align-items: center;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .status-badge.live {
            background: rgba(239, 68, 68, 0.15);
            color: var(--red);
            animation: pulse 2s ease-in-out infinite;
        }

        .status-badge.ft { background: rgba(34, 197, 94, 0.15); color: var(--accent); }
        .status-badge.ns { background: rgba(59, 130, 246, 0.15); color: var(--accent-2); }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }

        /* Form Guide */
        .form-guide {
            display: flex;
            gap: 4px;
        }

        .form-dot {
            width: 22px;
            height: 22px;
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            font-weight: 700;
        }

        .form-dot.W { background: rgba(34, 197, 94, 0.2); color: var(--accent); }
        .form-dot.D { background: rgba(249, 115, 22, 0.2); color: var(--orange); }
        .form-dot.L { background: rgba(239, 68, 68, 0.2); color: var(--red); }

        /* Recommendation Cards */
        .rec-card {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 22px;
            transition: all 0.3s;
        }

        .rec-card:hover {
            border-color: var(--border-accent);
            transform: translateY(-2px);
            box-shadow: var(--shadow);
        }

        .rec-card .rec-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 14px;
        }

        .rec-card .rec-title {
            font-size: 17px;
            font-weight: 700;
        }

        .rec-card .rec-desc {
            color: var(--text-secondary);
            font-size: 13px;
            margin-bottom: 16px;
        }

        .rec-pick {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid var(--border);
        }

        .rec-pick:last-child {
            border-bottom: none;
        }

        /* Risk Meter */
        .risk-meter {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .risk-bar {
            flex: 1;
            height: 6px;
            background: rgba(255,255,255,0.06);
            border-radius: 3px;
            overflow: hidden;
        }

        .risk-fill {
            height: 100%;
            border-radius: 3px;
            transition: width 0.5s ease;
        }

        .risk-fill.low { background: var(--accent); width: 33%; }
        .risk-fill.medium { background: var(--yellow); width: 66%; }
        .risk-fill.high { background: var(--red); width: 100%; }

        /* Alert */
        .alert {
            padding: 14px 18px;
            border-radius: var(--radius-sm);
            margin-bottom: 20px;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-success {
            background: rgba(34, 197, 94, 0.12);
            border: 1px solid rgba(34, 197, 94, 0.2);
            color: var(--accent);
        }

        .alert-error {
            background: rgba(239, 68, 68, 0.12);
            border: 1px solid rgba(239, 68, 68, 0.2);
            color: var(--red);
        }

        .alert-info {
            background: rgba(59, 130, 246, 0.12);
            border: 1px solid rgba(59, 130, 246, 0.2);
            color: var(--accent-2);
        }

        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 6px;
            margin-top: 24px;
        }

        .pagination a, .pagination span {
            padding: 8px 14px;
            border-radius: var(--radius-xs);
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
        }

        .pagination a {
            background: var(--bg-card);
            color: var(--text-secondary);
            border: 1px solid var(--border);
        }

        .pagination a:hover {
            color: var(--text-primary);
            border-color: var(--accent);
        }

        .pagination .active span {
            background: var(--accent);
            color: white;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: var(--text-muted);
        }

        .empty-state i {
            font-size: 48px;
            margin-bottom: 16px;
            display: block;
        }

        .empty-state h3 {
            font-size: 18px;
            color: var(--text-secondary);
            margin-bottom: 8px;
        }

        .empty-state p {
            font-size: 14px;
        }

        /* Tabs */
        .tabs {
            display: flex;
            gap: 4px;
            margin-bottom: 24px;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        .tab {
            padding: 10px 18px;
            font-size: 13px;
            font-weight: 600;
            color: var(--text-secondary);
            text-decoration: none;
            border-radius: var(--radius-sm);
            white-space: nowrap;
            transition: all 0.2s;
            border: 1px solid transparent;
        }

        .tab:hover { color: var(--text-primary); background: rgba(255,255,255,0.04); }
        .tab.active { color: var(--accent); background: var(--accent-glow); border-color: rgba(34,197,94,0.2); }

        /* Date Picker */
        .date-selector {
            display: flex;
            gap: 6px;
            overflow-x: auto;
            padding-bottom: 4px;
            margin-bottom: 24px;
        }

        .date-item {
            padding: 8px 16px;
            text-align: center;
            border-radius: var(--radius-sm);
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            color: var(--text-secondary);
            background: var(--bg-card);
            border: 1px solid var(--border);
            white-space: nowrap;
            transition: all 0.2s;
        }

        .date-item:hover { border-color: var(--accent); color: var(--text-primary); }
        .date-item.active { background: var(--accent); color: white; border-color: var(--accent); }
        .date-item.today { border-color: var(--accent-2); }

        /* Bottom Mobile Nav */
        .bottom-nav {
            display: none;
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            height: 72px;
            background: rgba(10, 14, 26, 0.95);
            backdrop-filter: blur(24px);
            -webkit-backdrop-filter: blur(24px);
            border-top: 1px solid var(--border);
            z-index: 200;
            padding: 0 8px;
            padding-bottom: env(safe-area-inset-bottom, 0);
        }

        .bottom-nav-inner {
            display: flex;
            align-items: center;
            justify-content: space-around;
            height: 100%;
            max-width: 500px;
            margin: 0 auto;
        }

        .bottom-nav-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 4px;
            text-decoration: none;
            color: var(--text-muted);
            font-size: 10px;
            font-weight: 600;
            padding: 6px 12px;
            border-radius: 12px;
            transition: all 0.25s ease;
            position: relative;
            min-width: 56px;
        }

        .bottom-nav-item i {
            font-size: 22px;
            transition: all 0.25s ease;
        }

        .bottom-nav-item span {
            letter-spacing: 0.2px;
        }

        .bottom-nav-item:hover {
            color: var(--text-secondary);
        }

        .bottom-nav-item.active {
            color: var(--accent);
        }

        .bottom-nav-item.active::before {
            content: '';
            position: absolute;
            top: -1px;
            left: 50%;
            transform: translateX(-50%);
            width: 24px;
            height: 3px;
            background: var(--accent);
            border-radius: 0 0 3px 3px;
        }

        .bottom-nav-item.active i {
            filter: drop-shadow(0 0 8px rgba(34, 197, 94, 0.5));
        }

        /* Parlay Slip Sticky */
        .parlay-slip-sticky {
            position: sticky;
            bottom: 20px;
            padding: 20px;
            background: var(--bg-card);
            border: 1px solid var(--border-accent);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            margin-top: 20px;
            z-index: 10;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .nav-links {
                display: none !important;
            }

            .nav-toggle { display: none; }

            .bottom-nav {
                display: block;
            }

            .main {
                padding: 16px;
                padding-bottom: 90px;
            }

            .nav {
                position: relative;
                height: auto;
                padding: 12px 16px;
            }

            .main {
                margin-top: 0;
            }

            .parlay-slip-sticky {
                bottom: 84px;
            }

            .nav-brand .logo {
                width: 36px;
                height: 36px;
                font-size: 18px;
                border-radius: 10px;
            }

            .nav-brand span {
                font-size: 18px;
            }

            .stats-grid { grid-template-columns: repeat(2, 1fr); gap: 10px; }
            .grid-2, .grid-3 { grid-template-columns: 1fr; }
            .grid-auto { grid-template-columns: 1fr; }
            .page-header h1 { font-size: 22px; }
            .match-team .team-name { font-size: 12px; }
            .match-score { font-size: 18px; min-width: 60px; }

            .date-selector {
                padding-bottom: 8px;
                -ms-overflow-style: none;
                scrollbar-width: none;
            }
            .date-selector::-webkit-scrollbar { display: none; }

            .rec-card { padding: 16px; }

            .page-header {
                flex-direction: column;
                align-items: stretch !important;
            }

            .page-header > div:last-child {
                min-width: unset !important;
            }
        }

        @media (max-width: 480px) {
            .stats-grid { grid-template-columns: 1fr 1fr; gap: 8px; }
            .stat-card { padding: 14px; }
            .stat-card .stat-value { font-size: 22px; }
            .stat-card .stat-label { font-size: 11px; }
            .section-title h2 { font-size: 16px; }
            .match-card { padding: 14px; }
        }

        /* Animations */
        .fade-in {
            animation: fadeIn 0.4s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .slide-up {
            animation: slideUp 0.5s ease;
        }

        @keyframes slideUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
    @stack('styles')
</head>
<body>
    <!-- Navigation -->
    <nav class="nav">
        <a href="{{ route('dashboard') }}" class="nav-brand">
            <div class="logo">⚽</div>
            <span>PARLEY</span>
        </a>

        <button class="nav-toggle" onclick="toggleNav()">
            <i class="ri-menu-line"></i>
        </button>

        <ul class="nav-links" id="navLinks">
            <li>
                <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
                    <i class="ri-dashboard-3-line"></i> Dashboard
                </a>
            </li>
            <li>
                <a href="{{ route('fixtures.index') }}" class="{{ request()->routeIs('fixtures.*') ? 'active' : '' }}">
                    <i class="ri-calendar-line"></i> Pertandingan
                </a>
            </li>
            <li>
                <a href="{{ route('leagues.index') }}" class="{{ request()->routeIs('leagues.*') ? 'active' : '' }}">
                    <i class="ri-trophy-line"></i> Liga
                </a>
            </li>
            <li>
                <a href="{{ route('parlays.index') }}" class="{{ request()->routeIs('parlays.*') ? 'active' : '' }}">
                    <i class="ri-stack-line"></i> Parlay
                </a>
            </li>
            <li>
                <a href="{{ route('history.index') }}" class="{{ request()->routeIs('history.*') ? 'active' : '' }}">
                    <i class="ri-bar-chart-2-line"></i> History
                </a>
            </li>
            <li>
                <a href="{{ route('sync.index') }}" class="{{ request()->routeIs('sync.*') ? 'active' : '' }}">
                    <i class="ri-refresh-line"></i> Sync
                </a>
            </li>
        </ul>
    </nav>

    <!-- Main Content -->
    <main class="main fade-in">
        @if(session('success'))
            <div class="alert alert-success">
                <i class="ri-check-line"></i> {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-error">
                <i class="ri-error-warning-line"></i> {{ session('error') }}
            </div>
        @endif

        @yield('content')
    </main>

    <!-- Bottom Navigation (Mobile) -->
    <nav class="bottom-nav">
        <div class="bottom-nav-inner">
            <a href="{{ route('dashboard') }}" class="bottom-nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <i class="ri-dashboard-3-line"></i>
                <span>Home</span>
            </a>
            <a href="{{ route('fixtures.index') }}" class="bottom-nav-item {{ request()->routeIs('fixtures.*') ? 'active' : '' }}">
                <i class="ri-calendar-line"></i>
                <span>Match</span>
            </a>
            <a href="{{ route('parlays.index') }}" class="bottom-nav-item {{ request()->routeIs('parlays.*') ? 'active' : '' }}" style="position: relative;">
                <div style="width: 44px; height: 44px; background: var(--gradient-1); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-top: -18px; box-shadow: 0 4px 20px rgba(34, 197, 94, 0.4); border: 3px solid var(--bg-primary);">
                    <i style="font-size: 20px; color: white;">⚽</i>
                </div>
                <span style="margin-top: 0;">Parlay</span>
            </a>
            <a href="{{ route('sync.index') }}" class="bottom-nav-item {{ request()->routeIs('sync.*') ? 'active' : '' }}">
                <i class="ri-refresh-line"></i>
                <span>Sync</span>
            </a>
            <a href="{{ route('history.index') }}" class="bottom-nav-item {{ request()->routeIs('history.*') ? 'active' : '' }}">
                <i class="ri-bar-chart-2-line"></i>
                <span>Stats</span>
            </a>
        </div>
    </nav>

    <script>
        function toggleNav() {
            document.getElementById('navLinks').classList.toggle('show');
        }

        // Close mobile nav on link click
        document.querySelectorAll('.nav-links a').forEach(link => {
            link.addEventListener('click', () => {
                document.getElementById('navLinks').classList.remove('show');
            });
        });
    </script>
    @stack('scripts')
</body>
</html>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Notifikasi | FTM Society</title>
    @vite('resources/css/app.css')
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <meta name="theme-color" content="#7A2B4A">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/ftm-typography.css') }}">
    <link rel="stylesheet" href="{{ asset('css/ftm-member-portal.css') }}?v={{ filemtime(public_path('css/ftm-member-portal.css')) }}">

    <style>
        :root {
            --pink: #EE4E8B;
            --cherry: #7A2B4A;
            --petal: #F4C9DF;
            --rising: #FCF9F2;
            --layl: #1C1C1C;
            --green: #1A7A5E;
            --card-bg: #FFFDF9;
            --muted: #6F5E66;
            --line: rgba(122, 43, 74, .14);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Poppins', system-ui, sans-serif;
            background: var(--rising);
            color: var(--layl);
            -webkit-font-smoothing: antialiased;
        }

        .main-content {
            padding: 2.5rem;
            max-width: 920px;
            margin: 0 auto;
            width: 100%;
        }

        /* ============================================================
           MASTHEAD — status first, then actions
           ============================================================ */
        .nt-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 1.5rem;
            flex-wrap: wrap;
            padding-bottom: 1.15rem;
            border-bottom: 1px solid var(--line);
            margin-bottom: 1.15rem;
        }

        .nt-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: .45rem;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .2em;
            text-transform: uppercase;
            color: var(--cherry);
        }

        .nt-eyebrow i { color: var(--pink); font-size: .82rem; }

        .nt-head h1 {
            font-family: 'Nord', 'Poppins', sans-serif;
            font-size: 1.7rem;
            font-weight: 900;
            letter-spacing: -.02em;
            color: var(--cherry) !important;
            margin-top: .35rem;
        }

        .nt-sub {
            font-size: .9rem;
            color: var(--muted);
            margin-top: .3rem;
            max-width: 46ch;
        }

        /* Portal sets paragraph size with !important; keep the supporting copy quiet. */
        .main-content .nt-sub,
        .main-content .nt-empty-copy { font-size: .88rem !important; }

        .nt-aside {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: .85rem;
        }

        .nt-stat {
            display: flex;
            align-items: baseline;
            gap: .5rem;
        }

        .nt-stat-num {
            font-family: 'Nord', 'Poppins', sans-serif;
            font-size: 2.5rem;
            font-weight: 900;
            line-height: .9;
            color: var(--pink);
            font-variant-numeric: tabular-nums;
        }

        .nt-stat-label {
            font-size: 10px;
            font-weight: 700;
            letter-spacing: .14em;
            text-transform: uppercase;
            color: var(--muted);
            line-height: 1.35;
            white-space: nowrap;
        }

        .nt-stat.is-clear .nt-stat-num { color: var(--green); font-size: 1.9rem; }
        .nt-stat.is-clear .nt-stat-label { color: var(--green); }

        .nt-actions {
            display: flex;
            gap: .5rem;
            flex-wrap: wrap;
        }

        .nt-btn {
            display: inline-flex;
            align-items: center;
            gap: .45rem;
            padding: .55rem .95rem;
            border-radius: 999px;
            font-family: 'Nord', 'Poppins', sans-serif;
            font-size: .76rem;
            font-weight: 700;
            letter-spacing: .02em;
            text-decoration: none;
            border: 1px solid rgba(122, 43, 74, .22);
            color: var(--cherry);
            background: #fff;
            cursor: pointer;
            transition: background .18s ease, border-color .18s ease, color .18s ease, transform .18s ease;
        }

        .nt-btn:hover { background: #F8EDF2; border-color: rgba(122, 43, 74, .4); transform: translateY(-1px); }

        /* Portal typography uses !important; keep controls on one scale. */
        .main-content .nt-btn { font-size: .76rem !important; }

        .nt-btn:focus-visible { outline: 2px solid var(--pink); outline-offset: 2px; }

        .nt-btn.primary {
            background: var(--pink);
            border-color: var(--pink);
            color: #fff;
        }

        .nt-btn.primary:hover { background: #D93F7A; border-color: #D93F7A; }

        /* ============================================================
           FILTERS
           ============================================================ */
        .nt-filters {
            display: flex;
            align-items: center;
            gap: .35rem;
            flex-wrap: wrap;
            margin-bottom: 1.35rem;
        }

        .nt-filter {
            display: inline-flex;
            align-items: center;
            gap: .45rem;
            padding: .45rem .85rem;
            border-radius: 999px;
            font-size: .78rem;
            font-weight: 600;
            text-decoration: none;
            color: var(--cherry);
            border: 1px solid transparent;
            transition: background .18s ease, border-color .18s ease;
        }

        .nt-filter:hover { background: #F8EDF2; }

        .nt-filter.is-active {
            background: #fff;
            border-color: rgba(122, 43, 74, .22);
            box-shadow: 0 2px 8px rgba(122, 43, 74, .08);
            font-weight: 700;
        }

        .nt-filter:focus-visible { outline: 2px solid var(--pink); outline-offset: 2px; }

        .nt-filter-count {
            min-width: 1.35rem;
            padding: 0 .35rem;
            height: 1.35rem;
            display: inline-grid;
            place-items: center;
            border-radius: 999px;
            background: rgba(122, 43, 74, .08);
            font-size: .68rem;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
        }

        .nt-filter.is-active .nt-filter-count { background: var(--pink); color: #fff; }

        /* ============================================================
           FEED — signature: chronological rail
           ============================================================ */
        .nt-feed { display: grid; gap: 1.6rem; }

        .nt-group-head {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: .75rem;
            margin-bottom: .7rem;
            padding-left: 1.4rem;
        }

        .main-content h2.nt-group-title {
            font-family: 'Nord', 'Poppins', sans-serif;
            font-size: .82rem !important;
            font-weight: 800 !important;
            letter-spacing: .08em !important;
            line-height: 1.4 !important;
            text-transform: uppercase;
            color: var(--cherry) !important;
        }

        .nt-group-count {
            font-size: .72rem;
            color: var(--muted);
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }

        .nt-rail {
            list-style: none;
            position: relative;
            padding-left: 1.4rem;
            display: grid;
            gap: .6rem;
        }

        .nt-rail::before {
            content: '';
            position: absolute;
            left: .34rem;
            top: .5rem;
            bottom: .5rem;
            width: 1px;
            background: var(--line);
        }

        .nt-row { position: relative; }

        .nt-node {
            position: absolute;
            left: -1.4rem;
            top: 1.55rem;
            width: .68rem;
            height: .68rem;
            border-radius: 999px;
            background: var(--card-bg);
            border: 2px solid rgba(122, 43, 74, .3);
            z-index: 1;
        }

        .nt-item.unread .nt-node {
            background: var(--pink);
            border-color: var(--pink);
            box-shadow: 0 0 0 4px rgba(238, 78, 139, .16);
        }

        .nt-item {
            display: flex;
            align-items: flex-start;
            gap: .85rem;
            background: var(--card-bg);
            border: 1px solid rgba(122, 43, 74, .12);
            border-radius: 14px;
            padding: .95rem 1.05rem;
            text-decoration: none;
            color: inherit;
            position: relative;
            transition: transform .16s ease, box-shadow .16s ease, border-color .16s ease;
        }

        .nt-item:hover {
            transform: translateY(-1px);
            border-color: rgba(238, 78, 139, .35);
            box-shadow: 0 10px 24px rgba(122, 43, 74, .09);
        }

        .nt-item:focus-visible {
            outline: 2px solid var(--pink);
            outline-offset: 2px;
        }

        .nt-item.unread {
            background: linear-gradient(90deg, rgba(244, 201, 223, .42), var(--card-bg) 46%);
            border-color: rgba(238, 78, 139, .28);
        }

        .nt-ico {
            width: 38px;
            height: 38px;
            border-radius: 11px;
            display: grid;
            place-items: center;
            flex-shrink: 0;
            font-size: .92rem;
            background: #F1EDE6;
            color: var(--muted);
        }

        .nt-ico--booking { background: #FCE4EE; color: var(--pink); }
        .nt-ico--payment { background: #E4F3ED; color: var(--green); }
        .nt-ico--reminder { background: #F7E7EE; color: var(--cherry); }
        .nt-ico--info { background: #F1EDE6; color: var(--muted); }

        .nt-item.unread .nt-ico { box-shadow: 0 0 0 1px rgba(255, 255, 255, .9) inset; }

        .nt-main { flex: 1; min-width: 0; display: block; }

        .nt-item-top {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: .75rem;
        }

        .nt-title {
            font-family: 'Nord', 'Poppins', sans-serif;
            font-weight: 700;
            font-size: .9rem;
            line-height: 1.35;
            color: var(--layl);
        }

        .nt-item.unread .nt-title { color: var(--cherry); }

        .nt-time {
            flex-shrink: 0;
            font-size: .7rem;
            font-weight: 700;
            color: var(--muted);
            font-variant-numeric: tabular-nums;
            letter-spacing: .02em;
        }

        .nt-body {
            display: block;
            font-size: .82rem;
            line-height: 1.5;
            color: var(--muted);
            margin-top: .18rem;
            overflow-wrap: anywhere;
        }

        .nt-meta {
            display: flex;
            align-items: center;
            gap: .5rem;
            margin-top: .45rem;
            font-size: .68rem;
            color: rgba(122, 43, 74, .62);
        }

        .nt-type {
            font-weight: 700;
            letter-spacing: .08em;
            text-transform: uppercase;
            color: var(--cherry);
        }

        .nt-meta-dot { width: 3px; height: 3px; border-radius: 999px; background: rgba(122, 43, 74, .35); }

        .nt-go {
            align-self: center;
            font-size: .7rem;
            color: rgba(122, 43, 74, .35);
            transition: transform .16s ease, color .16s ease;
        }

        .nt-item:hover .nt-go { transform: translateX(2px); color: var(--pink); }

        .nt-sr {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
        }

        /* ============================================================
           EMPTY + FLASH
           ============================================================ */
        .nt-empty {
            text-align: center;
            padding: 2.75rem 1.5rem;
            background: var(--card-bg);
            border-radius: 18px;
            border: 1px dashed rgba(122, 43, 74, .25);
            max-width: 620px;
            margin: 0 auto;
        }

        .nt-empty-ico {
            width: 54px;
            height: 54px;
            margin: 0 auto .9rem;
            border-radius: 999px;
            display: grid;
            place-items: center;
            background: #FCE4EE;
            color: var(--pink);
            font-size: 1.25rem;
        }

        .nt-empty-title {
            font-family: 'Instrument Serif', Georgia, serif !important;
            font-size: 1.55rem;
            font-weight: 400 !important;
            letter-spacing: 0 !important;
            color: var(--cherry) !important;
        }

        .nt-empty-copy {
            font-size: .84rem;
            color: var(--muted);
            margin: .35rem auto 1.1rem;
            max-width: 40ch;
            line-height: 1.55;
        }
        .nt-flash {
            display: flex;
            align-items: center;
            gap: .5rem;
            background: #E4F3ED;
            color: var(--green);
            border: 1px solid rgba(26, 122, 94, .18);
            border-radius: 12px;
            padding: .7rem .95rem;
            font-size: .82rem;
            font-weight: 600;
            margin-bottom: 1.1rem;
        }

        .nt-pagination {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: .75rem;
            flex-wrap: wrap;
            margin-top: 1.6rem;
            padding-top: 1.2rem;
            border-top: 1px solid var(--line);
        }

        .nt-page-btn {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            padding: .45rem .8rem;
            border-radius: 999px;
            border: 1px solid rgba(122, 43, 74, .2);
            color: var(--cherry);
            background: #fff;
            font-size: .74rem;
            font-weight: 600;
            text-decoration: none;
            transition: background .18s ease, border-color .18s ease;
        }

        .nt-page-btn:hover { background: #F8EDF2; border-color: rgba(122, 43, 74, .38); }
        .nt-page-btn:focus-visible { outline: 2px solid var(--pink); outline-offset: 2px; }

        .nt-page-btn.is-disabled {
            color: rgba(111, 94, 102, .45);
            background: transparent;
            border-color: rgba(122, 43, 74, .12);
            cursor: not-allowed;
            pointer-events: none;
        }

        .nt-page-info {
            font-size: .72rem;
            font-weight: 600;
            color: var(--muted);
            font-variant-numeric: tabular-nums;
        }

        /* ============================================================
           RESPONSIVE
           ============================================================ */
        @media (max-width: 768px) {
            .main-content { padding: 1.25rem; margin-top: 3.5rem; }
            .nt-head { align-items: flex-start; }
            .nt-head h1 { font-size: 1.4rem; }
            .nt-aside { width: 100%; flex-direction: column; align-items: stretch; gap: .9rem; }
            .nt-actions { width: 100%; }
            .nt-actions .nt-btn { justify-content: center; }
            .nt-actions form { display: flex; flex: 1 1 auto; }
            .nt-actions form .nt-btn { width: 100%; }
            .nt-stat-num { font-size: 2.1rem; }
            .nt-group-head { padding-left: 1.1rem; }
            .nt-rail { padding-left: 1.1rem; }
            .nt-node { left: -1.1rem; top: 1.4rem; }
            .nt-item { padding: .85rem .9rem; }
            .nt-go { display: none; }
        }

        @media (prefers-reduced-motion: reduce) {
            .nt-item, .nt-item:hover, .nt-go, .nt-btn, .nt-btn:hover { transition: none; transform: none; }
        }
    </style>
</head>
<body>
<div class="flex h-screen">
    @include('partials.member-sidebar')

    <button id="hamburger-btn" class="hamburger-btn" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </button>

    <main class="flex-1 overflow-y-auto">
        <div class="main-content">

            <header class="nt-head">
                <div>
                    <p class="nt-eyebrow"><i class="fas fa-bell"></i> Member Area &middot; Kotak Masuk</p>
                    <h1>Notifikasi</h1>
                    <p class="nt-sub">Kabar booking, pembayaran, dan pengingat kelas Anda, terbaru di atas.</p>
                </div>

                <div class="nt-aside">
                    <div class="nt-stat {{ $unreadCount === 0 ? 'is-clear' : '' }}">
                        <span class="nt-stat-num">
                            @if($unreadCount === 0)
                                <i class="fas fa-check" aria-hidden="true"></i>
                            @else
                                {{ $unreadCount }}
                            @endif
                        </span>
                        <span class="nt-stat-label">{{ $unreadCount === 0 ? 'Semua terbaca' : 'Belum dibaca' }}</span>
                    </div>

                    <div class="nt-actions">
                        <a href="{{ route('member.my-classes') }}" class="nt-btn">
                            <i class="fas fa-arrow-left"></i> Kembali
                        </a>
                        @if($unreadCount > 0)
                            <form method="POST" action="{{ route('member.notifications.read-all') }}">
                                @csrf
                                <button type="submit" class="nt-btn primary">
                                    <i class="fas fa-check-double"></i> Tandai semua dibaca
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            </header>

            @if(session('success'))
                <div class="nt-flash" role="status">
                    <i class="fas fa-circle-check"></i> {{ session('success') }}
                </div>
            @endif

            @if($totalCount > 0)
                <nav class="nt-filters" aria-label="Filter notifikasi">
                    <a href="{{ route('member.notifications') }}"
                       class="nt-filter {{ $filter === 'all' ? 'is-active' : '' }}"
                       @if($filter === 'all') aria-current="page" @endif>
                        Semua
                        <span class="nt-filter-count">{{ $totalCount }}</span>
                    </a>
                    <a href="{{ route('member.notifications', ['filter' => 'unread']) }}"
                       class="nt-filter {{ $filter === 'unread' ? 'is-active' : '' }}"
                       @if($filter === 'unread') aria-current="page" @endif>
                        Belum dibaca
                        <span class="nt-filter-count">{{ $unreadCount }}</span>
                    </a>
                </nav>
            @endif

            @if($notifications->isEmpty())
                <div class="nt-empty">
                    <div class="nt-empty-ico">
                        <i class="fas {{ $filter === 'unread' ? 'fa-check' : 'fa-bell-slash' }}"></i>
                    </div>
                    @if($filter === 'unread')
                        <h2 class="nt-empty-title">Semua sudah terbaca.</h2>
                        <p class="nt-empty-copy">Tidak ada notifikasi baru. Anda bisa kembali melihat seluruh riwayat kapan saja.</p>
                        <a href="{{ route('member.notifications') }}" class="nt-btn">
                            <i class="fas fa-list"></i> Lihat semua notifikasi
                        </a>
                    @else
                        <h2 class="nt-empty-title">Kotak masuk masih tenang.</h2>
                        <p class="nt-empty-copy">Info booking, pembayaran, dan pengingat kelas akan muncul di sini.</p>
                        <a href="{{ route('member.book') }}" class="nt-btn primary">
                            <i class="fas fa-calendar-plus"></i> Booking kelas
                        </a>
                    @endif
                </div>
            @else
                @php
                    $groups = $notifications->getCollection()->groupBy(
                        fn ($notification) => optional($notification->created_at)->toDateString() ?? 'unknown'
                    );
                @endphp

                <div class="nt-feed">
                    @foreach($groups as $dateKey => $items)
                        @php
                            $groupDate = $items->first()->created_at?->copy()->locale('id');
                            $groupLabel = match (true) {
                                $groupDate === null => 'Tanpa tanggal',
                                $groupDate->isToday() => 'Hari ini',
                                $groupDate->isYesterday() => 'Kemarin',
                                default => $groupDate->isoFormat('dddd, D MMMM Y'),
                            };
                        @endphp

                        <section class="nt-group" aria-label="{{ $groupLabel }}">
                            <div class="nt-group-head">
                                <h2 class="nt-group-title">{{ $groupLabel }}</h2>
                                <span class="nt-group-count">{{ $items->count() }} notifikasi</span>
                            </div>

                            <ol class="nt-rail">
                                @foreach($items as $notification)
                                    @php
                                        $data = $notification->data ?? [];
                                        $type = $data['type'] ?? 'info';
                                        $createdAt = $notification->created_at?->copy()->locale('id');

                                        [$icon, $typeLabel] = match ($type) {
                                            'booking' => ['fa-calendar-check', 'Booking'],
                                            'payment' => ['fa-wallet', 'Pembayaran'],
                                            'reminder' => ['fa-clock', 'Pengingat'],
                                            default => ['fa-circle-info', 'Info'],
                                        };
                                    @endphp

                                    <li class="nt-row">
                                        <a href="{{ route('member.notifications.read', $notification->id) }}"
                                           class="nt-item {{ $notification->read_at ? '' : 'unread' }}">
                                            <span class="nt-node" aria-hidden="true"></span>

                                            <span class="nt-ico nt-ico--{{ in_array($type, ['booking', 'payment', 'reminder'], true) ? $type : 'info' }}">
                                                <i class="fas {{ $icon }}"></i>
                                            </span>

                                            <span class="nt-main">
                                                <span class="nt-item-top">
                                                    <span class="nt-title">{{ $data['title'] ?? 'Notifikasi' }}</span>
                                                    @if($createdAt)
                                                        <time class="nt-time"
                                                              datetime="{{ $createdAt->toIso8601String() }}"
                                                              title="{{ $createdAt->isoFormat('dddd, D MMMM Y — HH:mm') }}">
                                                            {{ $createdAt->format('H:i') }}
                                                        </time>
                                                    @endif
                                                </span>

                                                @if(!empty($data['body']))
                                                    <span class="nt-body">{{ $data['body'] }}</span>
                                                @endif

                                                <span class="nt-meta">
                                                    <span class="nt-type">{{ $typeLabel }}</span>
                                                    @if($createdAt)
                                                        <span class="nt-meta-dot" aria-hidden="true"></span>
                                                        <span>{{ $createdAt->diffForHumans() }}</span>
                                                    @endif
                                                </span>
                                            </span>

                                            <i class="fas fa-chevron-right nt-go" aria-hidden="true"></i>
                                            <span class="nt-sr">{{ $notification->read_at ? 'Sudah dibaca' : 'Belum dibaca' }}</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ol>
                        </section>
                    @endforeach
                </div>

                @if($notifications->hasPages())
                    <nav class="nt-pagination" aria-label="Navigasi halaman notifikasi">
                        @if($notifications->onFirstPage())
                            <span class="nt-page-btn is-disabled" aria-disabled="true">
                                <i class="fas fa-arrow-left"></i> Sebelumnya
                            </span>
                        @else
                            <a href="{{ $notifications->previousPageUrl() }}" class="nt-page-btn">
                                <i class="fas fa-arrow-left"></i> Sebelumnya
                            </a>
                        @endif

                        <span class="nt-page-info">Halaman {{ $notifications->currentPage() }} dari {{ $notifications->lastPage() }}</span>

                        @if($notifications->hasMorePages())
                            <a href="{{ $notifications->nextPageUrl() }}" class="nt-page-btn">
                                Berikutnya <i class="fas fa-arrow-right"></i>
                            </a>
                        @else
                            <span class="nt-page-btn is-disabled" aria-disabled="true">
                                Berikutnya <i class="fas fa-arrow-right"></i>
                            </span>
                        @endif
                    </nav>
                @endif
            @endif
        </div>
    </main>
</div>

<script>
    function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebar-overlay');
        if (!sidebar) return;
        if (sidebar.classList.contains('active')) {
            sidebar.classList.remove('active');
            if (overlay) overlay.classList.remove('active');
            document.body.style.overflow = '';
        } else {
            sidebar.classList.add('active');
            if (overlay) overlay.classList.add('active');
            document.body.style.overflow = 'hidden';
        }
    }
</script>
</body>
</html>

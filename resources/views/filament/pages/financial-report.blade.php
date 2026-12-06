@php
    $report = $this->report;
    $rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
@endphp

<x-filament::page>
    <style>
        .fin-wrap { font-family: 'Poppins', system-ui, sans-serif; }
        .fin-toolbar {
            display: flex; flex-wrap: wrap; gap: .75rem; align-items: flex-end;
            background: #fff; border: 1px solid #f4c9df; border-radius: 14px;
            padding: 1rem 1.15rem; box-shadow: 0 4px 14px rgba(122,43,74,.07);
            margin-bottom: 1.25rem;
        }
        .fin-field { display: flex; flex-direction: column; gap: .3rem; }
        .fin-field label { font-size: .7rem; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; color: rgba(28,28,28,.55); }
        .fin-field select, .fin-field input {
            border: 1px solid #f4c9df; border-radius: 10px; padding: .5rem .7rem;
            font-size: .85rem; background: #fff; color: #1c1c1c; min-width: 170px;
        }
        .fin-field select:focus, .fin-field input:focus { outline: 2px solid #ee4e8b33; border-color: #ee4e8b; }
        .fin-spacer { flex: 1; }
        .fin-btn {
            display: inline-flex; align-items: center; gap: .4rem;
            background: #ee4e8b; color: #fff; font-weight: 700; font-size: .82rem;
            padding: .55rem .95rem; border-radius: 10px; text-decoration: none;
            border: none; cursor: pointer;
        }
        .fin-btn:hover { background: #d83d78; }

        .fin-cards {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 1rem; margin-bottom: 1.5rem;
        }
        .fin-card {
            background: #fff; border: 1px solid #f4c9df; border-radius: 14px;
            padding: 1.1rem 1.2rem; box-shadow: 0 4px 14px rgba(122,43,74,.07);
        }
        .fin-card-label { font-size: .72rem; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; color: rgba(28,28,28,.55); margin: 0 0 .35rem; }
        .fin-card-value { font-size: 1.5rem; font-weight: 800; margin: 0; line-height: 1.15; }
        .fin-card-sub { font-size: .74rem; color: rgba(28,28,28,.5); margin: .3rem 0 0; }
        .v-in { color: #1a7a5e; }
        .v-out { color: #c0392b; }
        .v-net { color: #7a2b4a; }

        .fin-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 1rem; margin-bottom: 1.5rem; }
        @media (max-width: 1024px) { .fin-grid { grid-template-columns: 1fr; } }
        .fin-panel {
            background: #fff; border: 1px solid #f4c9df; border-radius: 14px;
            padding: 1.1rem 1.2rem; box-shadow: 0 4px 14px rgba(122,43,74,.07);
        }
        .fin-panel h3 { font-size: .95rem; font-weight: 700; margin: 0 0 .85rem; color: #1c1c1c; }
        .fin-panel canvas { max-height: 320px; }

        .fin-table { width: 100%; border-collapse: collapse; font-size: .82rem; }
        .fin-table th { text-align: left; font-size: .7rem; text-transform: uppercase; letter-spacing: .04em; color: rgba(28,28,28,.5); padding: .5rem .6rem; border-bottom: 1px solid #f4c9df; }
        .fin-table td { padding: .55rem .6rem; border-bottom: 1px solid #fae0ee; color: #1c1c1c; }
        .fin-table tr:last-child td { border-bottom: none; }
        .fin-empty { text-align: center; color: rgba(28,28,28,.45); padding: 1.5rem; font-size: .85rem; }
        .fin-tag { display: inline-block; font-size: .68rem; font-weight: 700; padding: 2px 8px; border-radius: 999px; background: #fae0ee; color: #7a2b4a; }
    </style>

    <div class="fin-wrap">
        <div class="fin-toolbar">
            <div class="fin-field">
                <label>Periode</label>
                <select wire:model="range">
                    @foreach (\App\Filament\Pages\FinancialReport::rangeOptions() as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            @if ($range === 'custom')
                <div class="fin-field">
                    <label>Dari</label>
                    <input type="date" wire:model="from">
                </div>
                <div class="fin-field">
                    <label>Sampai</label>
                    <input type="date" wire:model="to">
                </div>
            @endif

            <div class="fin-spacer"></div>

            @if (auth('web')->user()?->hasPermission(\App\Support\UserPermission::FINANCE_EXPORT))
                <a href="{{ route('admin.export.finance.csv', ['from' => $report['exportFrom'], 'to' => $report['exportTo']]) }}" class="fin-btn" style="background:#16a34a;">
                    Export CSV
                </a>
                <a href="{{ route('admin.export.finance.pdf', ['from' => $report['exportFrom'], 'to' => $report['exportTo']]) }}" class="fin-btn" style="background:#be123c;">
                    Export PDF
                </a>
            @endif

            @if (\App\Filament\Resources\ExpenseResource::canCreate())
                <a href="{{ \App\Filament\Resources\ExpenseResource::getUrl('create') }}" class="fin-btn">
                    + Catat Pengeluaran
                </a>
            @endif
        </div>

        <p style="font-size:.8rem;color:rgba(28,28,28,.55);margin:0 0 1rem;">
            Periode: <strong>{{ $report['rangeLabel'] }}</strong>
        </p>

        <div class="fin-cards">
            <div class="fin-card">
                <p class="fin-card-label">Total Pemasukan</p>
                <p class="fin-card-value v-in">{{ $rp($report['income']) }}</p>
                <p class="fin-card-sub">
                    {{ $report['incomeCount'] }} transaksi sukses
                    @if ($report['incomeDelta'] != 0)
                        · {{ $report['incomeDelta'] > 0 ? '+' : '' }}{{ $report['incomeDelta'] }}%
                    @endif
                </p>
            </div>
            <div class="fin-card">
                <p class="fin-card-label">Total Pengeluaran</p>
                <p class="fin-card-value v-out">{{ $rp($report['expenseTotal']) }}</p>
                <p class="fin-card-sub">Biaya operasional tercatat</p>
            </div>
            <div class="fin-card">
                <p class="fin-card-label">Laba Bersih</p>
                <p class="fin-card-value v-net">{{ $rp($report['net']) }}</p>
                <p class="fin-card-sub">Pemasukan − Pengeluaran</p>
            </div>
            <div class="fin-card">
                <p class="fin-card-label">Aktivitas</p>
                <p class="fin-card-value" style="font-size:1.15rem;">
                    {{ number_format($report['totalMembers'], 0, ',', '.') }} member · {{ number_format($report['bookings'], 0, ',', '.') }} booking
                </p>
                <p class="fin-card-sub">{{ number_format($report['checkins'], 0, ',', '.') }} check-in pada periode ini</p>
            </div>
        </div>

        <div class="fin-grid">
            <div class="fin-panel">
                <h3>Arus Kas (Pemasukan vs Pengeluaran)</h3>
                <canvas id="finCashflowChart" height="150"></canvas>
            </div>
            <div class="fin-panel">
                <h3>Pengeluaran per Kategori</h3>
                <canvas id="finCategoryChart" height="150"></canvas>
            </div>
        </div>

        <div class="fin-panel">
            <h3>Pengeluaran Terbaru</h3>
            @if ($report['recentExpenses']->isEmpty())
                <p class="fin-empty">Belum ada pengeluaran tercatat.</p>
            @else
                <table class="fin-table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Keterangan</th>
                            <th>Kategori</th>
                            <th style="text-align:right;">Jumlah</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($report['recentExpenses'] as $expense)
                            <tr>
                                <td>{{ optional($expense->expense_date)->format('d M Y') }}</td>
                                <td>{{ $expense->title }}</td>
                                <td><span class="fin-tag">{{ \App\Models\Expense::CATEGORIES[$expense->category] ?? 'Lainnya' }}</span></td>
                                <td style="text-align:right;font-weight:700;color:#c0392b;">{{ $rp($expense->amount) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>

    <script type="application/json" id="fin-chart-data">{!! json_encode([
        'labels' => $report['labels'],
        'income' => $report['incomeSeries'],
        'expense' => $report['expenseSeries'],
        'catLabels' => $report['categoryLabels'],
        'catValues' => $report['categoryValues'],
    ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script>
        (function () {
            let cashflowChart = null;
            let categoryChart = null;

            const rupiah = (v) => 'Rp ' + Number(v || 0).toLocaleString('id-ID');

            function renderFinCharts() {
                const el = document.getElementById('fin-chart-data');
                const cashCanvas = document.getElementById('finCashflowChart');
                const catCanvas = document.getElementById('finCategoryChart');
                if (!el || !cashCanvas || !catCanvas || typeof Chart === 'undefined') return;

                let data;
                try { data = JSON.parse(el.textContent); } catch (e) { return; }

                if (cashflowChart) { cashflowChart.destroy(); cashflowChart = null; }
                if (categoryChart) { categoryChart.destroy(); categoryChart = null; }

                cashflowChart = new Chart(cashCanvas, {
                    type: 'line',
                    data: {
                        labels: data.labels,
                        datasets: [
                            {
                                label: 'Pemasukan',
                                data: data.income,
                                borderColor: '#1a7a5e',
                                backgroundColor: 'rgba(26,122,94,.12)',
                                fill: true, tension: .35, pointRadius: 2, borderWidth: 2,
                            },
                            {
                                label: 'Pengeluaran',
                                data: data.expense,
                                borderColor: '#c0392b',
                                backgroundColor: 'rgba(192,57,43,.10)',
                                fill: true, tension: .35, pointRadius: 2, borderWidth: 2,
                            },
                        ],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: { mode: 'index', intersect: false },
                        plugins: {
                            legend: { position: 'bottom' },
                            tooltip: { callbacks: { label: (ctx) => ctx.dataset.label + ': ' + rupiah(ctx.parsed.y) } },
                        },
                        scales: {
                            y: { ticks: { callback: (v) => 'Rp ' + Number(v).toLocaleString('id-ID') } },
                        },
                    },
                });

                const hasCat = data.catValues && data.catValues.length > 0;
                categoryChart = new Chart(catCanvas, {
                    type: 'doughnut',
                    data: {
                        labels: hasCat ? data.catLabels : ['Belum ada data'],
                        datasets: [{
                            data: hasCat ? data.catValues : [1],
                            backgroundColor: hasCat
                                ? ['#ee4e8b', '#7a2b4a', '#1a7a5e', '#e59a2c', '#5a1f37', '#f4c9df', '#9b59b6']
                                : ['#f4c9df'],
                            borderWidth: 0,
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { position: 'bottom' },
                            tooltip: {
                                callbacks: {
                                    label: (ctx) => hasCat
                                        ? ctx.label + ': ' + rupiah(ctx.parsed)
                                        : 'Belum ada data',
                                },
                            },
                        },
                    },
                });
            }

            document.addEventListener('DOMContentLoaded', renderFinCharts);
            document.addEventListener('livewire:load', () => {
                renderFinCharts();
                if (window.Livewire && Livewire.hook) {
                    Livewire.hook('message.processed', () => setTimeout(renderFinCharts, 50));
                }
            });
        })();
    </script>
</x-filament::page>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Pengeluaran</title>
    <style>
        * { font-family: DejaVu Sans, sans-serif; }
        body { font-size: 10px; color: #1c1c1c; }
        h1 { font-size: 16px; margin: 0 0 4px; color: #7a2b4a; }
        .meta { font-size: 10px; color: #555; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #7a2b4a; color: #fff; text-align: left; padding: 6px; font-size: 9px; }
        td { padding: 5px 6px; border-bottom: 1px solid #eee; }
        tr:nth-child(even) td { background: #faf5f7; }
        .num { text-align: right; }
        .total { margin-top: 10px; text-align: right; font-weight: bold; }
    </style>
</head>
<body>
    <h1>Laporan Pengeluaran - FTM Society</h1>
    <div class="meta">
        Periode: {{ $from ?: 'awal' }} s/d {{ $to ?: 'sekarang' }}
        @if($category) | Kategori: {{ $category }} @endif
        | Dicetak: {{ now()->format('d M Y H:i') }}
        | Total: {{ $expenses->count() }} transaksi
    </div>

    <table>
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>Judul</th>
                <th>Kategori</th>
                <th class="num">Nominal</th>
                <th>Catatan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($expenses as $e)
                <tr>
                    <td>{{ optional($e->expense_date)->format('d/m/Y') }}</td>
                    <td>{{ $e->title }}</td>
                    <td>{{ $e->category ?: '-' }}</td>
                    <td class="num">Rp {{ number_format((float) $e->amount, 0, ',', '.') }}</td>
                    <td>{{ $e->note ?: '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="5" style="text-align:center;padding:20px;color:#999;">Tidak ada data.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="total">
        Total Pengeluaran: Rp {{ number_format($expenses->sum(fn ($e) => (float) $e->amount), 0, ',', '.') }}
    </div>
</body>
</html>

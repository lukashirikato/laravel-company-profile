<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Keuangan</title>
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
    <h1>Laporan Keuangan - FTM Society</h1>
    <div class="meta">
        Periode: {{ $from ?: 'awal' }} s/d {{ $to ?: 'sekarang' }}
        | Dicetak: {{ now()->format('d M Y H:i') }}
    </div>

    <table>
        <thead>
            <tr>
                <th>Bulan</th>
                <th class="num">Pemasukan</th>
                <th class="num">Refund</th>
                <th class="num">Pengeluaran Lain</th>
                <th class="num">Total Pengeluaran</th>
                <th class="num">Laba Bersih</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                <tr>
                    <td>{{ $row[0] }}</td>
                    <td class="num">Rp {{ number_format((float) $row[1], 0, ',', '.') }}</td>
                    <td class="num">Rp {{ number_format((float) $row[2], 0, ',', '.') }}</td>
                    <td class="num">Rp {{ number_format((float) $row[3], 0, ',', '.') }}</td>
                    <td class="num">Rp {{ number_format((float) $row[4], 0, ',', '.') }}</td>
                    <td class="num">Rp {{ number_format((float) $row[5], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="6" style="text-align:center;padding:20px;color:#999;">Tidak ada data.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="total">
        Laba Bersih: Rp {{ number_format((float) collect($rows)->sum(fn ($r) => (float) $r[5]), 0, ',', '.') }}
    </div>
</body>
</html>

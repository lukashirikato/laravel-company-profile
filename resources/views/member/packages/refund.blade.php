<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Ajukan Refund - FTM Society</title>

    @vite('resources/css/app.css')
    <link rel="stylesheet" href="{{ asset('css/ftm-typography.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,300;0,400;0,500;0,600;0,700;1,400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/ftm-member-portal.css') }}?v={{ filemtime(public_path('css/ftm-member-portal.css')) }}">

    @php
        $rp = fn ($n) => 'Rp ' . number_format((int) $n, 0, ',', '.');
    @endphp

    <style>
        .rf-page {
            width: 100%;
            max-width: 880px;
            margin: 0 auto;
            padding: 2rem 1.25rem 4rem;
        }
        @media (max-width: 768px) {
            .rf-page { padding: 4.5rem 1rem 3rem; }
        }

        .rf-back {
            display: inline-flex;
            align-items: center;
            gap: .5rem;
            margin-bottom: 1.1rem;
            font-family: 'Poppins', sans-serif;
            font-size: .82rem;
            font-weight: 600;
            color: #7A2B4A;
            text-decoration: none;
        }
        .rf-back:hover { color: #EE4E8B; }

        .rf-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: .45rem;
            margin: 0 0 .4rem;
            font-family: 'Poppins', sans-serif;
            font-size: .72rem !important;
            font-weight: 700;
            letter-spacing: .08em;
            text-transform: uppercase;
            color: #EE4E8B !important;
        }

        .rf-head h1 {
            font-family: 'Nord', 'Poppins', sans-serif !important;
            font-size: 1.65rem !important;
            font-weight: 800 !important;
            line-height: 1.2 !important;
            color: #7A2B4A !important;
            margin: 0 0 .35rem;
        }
        .rf-head p.rf-sub {
            margin: 0 0 1.5rem;
            font-size: .9rem !important;
            color: rgba(28, 28, 28, .62) !important;
            line-height: 1.55 !important;
        }

        .rf-alert {
            display: flex;
            align-items: flex-start;
            gap: .6rem;
            border-radius: .85rem;
            padding: .85rem 1rem;
            margin-bottom: 1.1rem;
            font-family: 'Poppins', sans-serif;
            font-size: .85rem;
            background: #FDECEF;
            border: 1px solid #F6C9D4;
            color: #9D2244;
        }

        .rf-summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: .75rem;
            margin-bottom: 1.25rem;
        }
        .rf-summary-item {
            background: #FFFFFF;
            border: 1px solid rgba(244, 201, 223, .7);
            border-radius: .9rem;
            padding: .8rem .95rem;
        }
        .rf-summary-item span {
            display: block;
            font-family: 'Poppins', sans-serif;
            font-size: .68rem;
            font-weight: 600;
            letter-spacing: .05em;
            text-transform: uppercase;
            color: rgba(28, 28, 28, .5);
            margin-bottom: .3rem;
        }
        .rf-summary-item strong {
            display: block;
            font-family: 'Poppins', sans-serif;
            font-size: .95rem;
            font-weight: 700;
            color: #3D2B33;
            overflow-wrap: anywhere;
        }
        .rf-summary-item.rf-accent {
            background: linear-gradient(135deg, rgba(238, 78, 139, .1), rgba(122, 43, 74, .08));
            border-color: rgba(238, 78, 139, .28);
        }
        .rf-summary-item.rf-accent strong { color: #7A2B4A; }

        .rf-card {
            background: #FFFFFF;
            border: 1px solid rgba(244, 201, 223, .7);
            border-radius: 1.1rem;
            box-shadow: 0 12px 30px rgba(118, 38, 69, .08);
            padding: 1.4rem;
        }
        @media (min-width: 640px) {
            .rf-card { padding: 1.7rem; }
        }

        .rf-card-title {
            font-family: 'Nord', 'Poppins', sans-serif !important;
            font-size: 1rem !important;
            font-weight: 800 !important;
            color: #7A2B4A !important;
            margin: 0 0 1rem;
        }

        .rf-field { margin-bottom: 1rem; }
        .rf-field label {
            display: block;
            font-family: 'Poppins', sans-serif;
            font-size: .8rem !important;
            font-weight: 600 !important;
            color: #4A3540;
            margin-bottom: .4rem;
        }
        .rf-field input,
        .rf-field textarea,
        .rf-field select {
            width: 100%;
            border: 1px solid rgba(244, 201, 223, .9) !important;
            border-radius: .7rem !important;
            padding: .7rem .9rem !important;
            font-family: 'Poppins', sans-serif;
            font-size: .875rem !important;
            color: #3D2B33;
            background: #FFF !important;
            outline: none;
            transition: border-color .15s ease, box-shadow .15s ease;
            box-shadow: none !important;
        }
        .rf-field input:focus,
        .rf-field textarea:focus,
        .rf-field select:focus {
            border-color: #EE4E8B !important;
            box-shadow: 0 0 0 3px rgba(238, 78, 139, .15) !important;
        }
        .rf-field textarea { resize: vertical; min-height: 90px; }
        .rf-field select { cursor: pointer; }

        .rf-row {
            display: grid;
            grid-template-columns: 1fr;
            gap: 0 1rem;
        }
        @media (min-width: 640px) {
            .rf-row { grid-template-columns: 1fr 1fr; }
        }

        .rf-note {
            display: flex;
            align-items: flex-start;
            gap: .6rem;
            margin-top: .35rem;
            padding: .8rem .95rem;
            border-radius: .85rem;
            background: rgba(244, 201, 223, .3);
            border: 1px solid rgba(238, 78, 139, .22);
            font-family: 'Poppins', sans-serif;
            font-size: .76rem;
            line-height: 1.55;
            color: rgba(28, 28, 28, .72);
        }
        .rf-note i { color: #1A7A5E; margin-top: .15rem; }

        .rf-actions {
            display: flex;
            flex-wrap: wrap;
            gap: .65rem;
            margin-top: 1.35rem;
        }
        .rf-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: .5rem;
            border: 0;
            border-radius: .8rem;
            padding: .8rem 1.35rem;
            font-family: 'Nord', 'Poppins', sans-serif;
            font-size: .85rem !important;
            font-weight: 800;
            letter-spacing: .03em;
            text-decoration: none;
            cursor: pointer;
            transition: transform .12s ease, background .15s ease, box-shadow .15s ease;
        }
        .rf-btn--primary {
            background: linear-gradient(135deg, #EE4E8B, #7A2B4A);
            color: #FFFFFF !important;
            box-shadow: 0 12px 24px rgba(122, 43, 74, .24);
        }
        .rf-btn--primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 16px 28px rgba(122, 43, 74, .3);
        }
        .rf-btn--primary:active { transform: scale(.99); }
        .rf-btn--ghost {
            background: #F3ECF0;
            color: #7A2B4A !important;
        }
        .rf-btn--ghost:hover { background: #EADCE4; }
    </style>
</head>

<body class="bg-cream h-screen overflow-hidden">

<div class="flex h-screen">

    @include('partials.member-sidebar')

    <button id="hamburger-btn" class="hamburger-btn" onclick="toggleSidebar()" type="button" aria-label="Buka menu">
        <i class="fas fa-bars"></i>
    </button>

    <main class="flex-1 overflow-y-auto">
        <div class="rf-page">

            <a href="{{ route('member.packages.index') }}" class="rf-back">
                <i class="fas fa-arrow-left"></i> Kembali ke Paket Saya
            </a>

            <header class="rf-head">
                <p class="rf-eyebrow"><i class="fas fa-rotate-left"></i> Member Area &middot; Refund</p>
                <h1>Ajukan Refund Paket</h1>
                <p class="rf-sub">Isi data rekening tujuan. Admin akan meninjau sebelum dana dikembalikan.</p>
            </header>

            @if($errors->any())
                <div class="rf-alert" role="alert">
                    <i class="fas fa-circle-exclamation" style="margin-top:.1rem;"></i>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <div class="rf-summary">
                <div class="rf-summary-item">
                    <span>Paket</span>
                    <strong>{{ $order->package->name ?? 'Paket' }}</strong>
                </div>
                <div class="rf-summary-item">
                    <span>Kode Order</span>
                    <strong>#{{ $order->order_code }}</strong>
                </div>
                <div class="rf-summary-item">
                    <span>Total Dibayar</span>
                    <strong>{{ $rp($paid) }}</strong>
                </div>
                <div class="rf-summary-item rf-accent">
                    <span>Estimasi Refund</span>
                    <strong>{{ $rp($suggestion) }}</strong>
                </div>
            </div>

            <form class="rf-card" method="POST" action="{{ route('member.packages.refund.submit', $order->id) }}">
                @csrf

                <h2 class="rf-card-title">Data Pengajuan</h2>

                <div class="rf-field">
                    <label for="refund_reason">Alasan Refund</label>
                    <textarea id="refund_reason" name="refund_reason" rows="3" required maxlength="1000" placeholder="Contoh: tidak jadi mengikuti kelas karena pindah kota">{{ old('refund_reason') }}</textarea>
                </div>

                <div class="rf-row">
                    <div class="rf-field">
                        <label for="refund_bank">Bank Tujuan</label>
                        <select id="refund_bank" name="refund_bank" required>
                            <option value="" disabled {{ old('refund_bank') ? '' : 'selected' }}>Pilih bank</option>
                            @foreach(['BCA', 'BNI', 'BRI', 'Mandiri', 'BSI', 'CIMB Niaga', 'Permata', 'Lainnya'] as $bank)
                                <option value="{{ $bank }}" {{ old('refund_bank') === $bank ? 'selected' : '' }}>{{ $bank }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="rf-field">
                        <label for="refund_account_name">Nama Pemilik Rekening</label>
                        <input id="refund_account_name" name="refund_account_name" type="text" required maxlength="150" placeholder="Nama sesuai rekening" value="{{ old('refund_account_name') }}">
                    </div>
                </div>

                <div class="rf-field">
                    <label for="refund_account_number">Nomor Rekening</label>
                    <input id="refund_account_number" name="refund_account_number" type="text" required maxlength="50" placeholder="Contoh: 1234567890" value="{{ old('refund_account_number') }}">
                </div>

                <div class="rf-note">
                    <i class="fas fa-circle-info"></i>
                    <span>Nominal akhir ditentukan admin berdasarkan sisa kelas yang belum terpakai (prorata). Refund diproses manual ke rekening yang kamu isi.</span>
                </div>

                <div class="rf-actions">
                    <button type="submit" class="rf-btn rf-btn--primary">
                        <i class="fas fa-paper-plane"></i> Kirim Pengajuan
                    </button>
                    <a href="{{ route('member.packages.index') }}" class="rf-btn rf-btn--ghost">Batal</a>
                </div>
            </form>

        </div>
    </main>
</div>

</body>
</html>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verifikasi 2FA - {{ config('app.name') }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0; min-height: 100vh; display: grid; place-items: center;
            font-family: 'Poppins', system-ui, sans-serif; background: #fff7fb; color: #1c1c1c; padding: 1rem;
        }
        .card {
            width: 100%; max-width: 420px; background: #fff; border: 1px solid #f4c9df;
            border-radius: 18px; padding: 1.5rem; box-shadow: 0 18px 40px rgba(122,43,74,.12);
        }
        h1 { font-size: 1.25rem; margin: 0 0 .35rem; color: #7a2b4a; }
        p { font-size: .88rem; color: rgba(28,28,28,.65); line-height: 1.55; margin: 0 0 1rem; }
        label { display: block; font-size: .72rem; font-weight: 800; text-transform: uppercase; letter-spacing: .05em; color: rgba(28,28,28,.55); margin-bottom: .35rem; }
        input {
            width: 100%; padding: .75rem .85rem; border: 1px solid #f4c9df; border-radius: 10px;
            font-size: 1.05rem; letter-spacing: .18em; text-align: center; font-weight: 700; color: #1c1c1c;
        }
        input:focus { outline: 2px solid #ee4e8b44; border-color: #ee4e8b; }
        button {
            width: 100%; margin-top: .9rem; padding: .75rem .9rem; border: 0; border-radius: 10px;
            background: #ee4e8b; color: #fff; font-weight: 800; font-size: .9rem; cursor: pointer;
        }
        button:hover { background: #d83d78; }
        .error { margin: .65rem 0 0; padding: .55rem .7rem; border-radius: 8px; background: #ffe4e6; color: #be123c; font-size: .8rem; }
        .hint { margin-top: 1rem; font-size: .75rem; color: rgba(28,28,28,.5); text-align: center; }
        .logout { background: none; color: #7a2b4a; font-weight: 700; font-size: .75rem; padding: 0; margin-top: .65rem; }
    </style>
</head>
<body>
    <div class="card">
        <form method="POST" action="{{ route('two-factor.verify') }}">
            @csrf

            <h1>Verifikasi 2FA</h1>
            <p>Masukkan 6 digit kode dari aplikasi authenticator. Kamu juga bisa memakai recovery code.</p>

            <label for="code">Kode 2FA</label>
            <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" autofocus
                   value="{{ old('code') }}" placeholder="000000">

            @if ($errors->any())
                <div class="error">{{ $errors->first() }}</div>
            @endif

            <button type="submit">Verifikasi</button>

            <div class="hint">Kode berubah setiap 30 detik.</div>
        </form>

        <form method="POST" action="{{ route('filament.auth.logout') }}">
            @csrf
            <button type="submit" class="logout">Keluar</button>
        </form>
    </div>
</body>
</html>

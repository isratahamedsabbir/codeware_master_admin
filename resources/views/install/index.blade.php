<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Setup</title>
    {{-- Self-contained: assets may not be built and settings can't be read yet. --}}
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 1rem; background: #f4f5f7; color: #18181b; font: 15px/1.5 system-ui, sans-serif; }
        main { width: 100%; max-width: 26rem; background: #fff; border: 1px solid #e4e4e7; border-radius: .75rem; padding: 1.75rem; }
        h1 { margin: 0; font-size: 1.25rem; }
        p { margin: .25rem 0 1.25rem; color: #52525b; }
        label { display: block; margin-bottom: .9rem; font-weight: 600; font-size: .875rem; }
        input { display: block; width: 100%; margin-top: .3rem; padding: .55rem .7rem; border: 1px solid #d4d4d8; border-radius: .5rem; font: inherit; font-weight: 400; }
        small { display: block; margin-top: .3rem; color: #71717a; font-weight: 400; }
        button { width: 100%; margin-top: .5rem; padding: .65rem; border: 0; border-radius: .5rem; background: #18181b; color: #fff; font: inherit; font-weight: 600; cursor: pointer; }
        button:disabled { opacity: .6; cursor: wait; }
        .errors { margin-bottom: 1rem; padding: .7rem .9rem; border-radius: .5rem; background: #fef2f2; color: #b91c1c; overflow-wrap: anywhere; }
        .login { margin-bottom: .9rem; padding: .7rem .9rem; border-radius: .5rem; background: #f4f4f5; font-size: .875rem; }
        #loader { position: fixed; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 1rem; background: rgb(255 255 255 / .92); font-weight: 600; }
        #loader[hidden] { display: none; }
        #loader img { max-width: 120px; max-height: 120px; }
        .row { display: grid; grid-template-columns: 2fr 1fr; gap: .75rem; }
    </style>
</head>
<body>
<main>
    <h1>{{ $step === 1 ? 'Database setup' : 'Admin panel setup' }}</h1>
    <p>
        Step {{ $step }} of 2.
        {{ $step === 1
            ? 'Enter an existing, empty MySQL database. Its tables will be created now.'
            : 'The database is ready. Choose the admin domain.' }}
    </p>

    @if ($problems)
        <div class="errors" role="alert">
            @foreach ($problems as $problem)
                <div>{{ $problem }}</div>
            @endforeach
        </div>
    @endif

    <form method="post" action="/">
        <label>Setup code
            <input name="setup_code" value="{{ $input['setup_code'] ?? '' }}" required autofocus autocomplete="off" spellcheck="false">
            <small>Open <code>storage/app/setup-code.txt</code> on the server and copy the code.</small>
        </label>
        @if ($step === 1)
            <label>Database name
                <input name="database" value="{{ $input['database'] ?? '' }}" required>
            </label>
            <label>Database username
                <input name="username" value="{{ $input['username'] ?? 'root' }}" required>
            </label>
            <label>Database password
                <input type="password" name="password">
            </label>
            <div class="row">
                <label>Host
                    <input name="host" value="{{ $input['host'] ?? '127.0.0.1' }}" required>
                </label>
                <label>Port
                    <input type="number" name="port" value="{{ $input['port'] ?? 3306 }}" required>
                </label>
            </div>
            <button type="submit">Check and migrate</button>
        @else
            <label>Admin domain
                <input name="domain" value="{{ $input['domain'] ?? '' }}" placeholder="admin.codeware.com" required autocomplete="off" spellcheck="false">
            </label>
            <label>Admin password
                <input type="password" name="admin_password" minlength="12" required autocomplete="new-password">
            </label>
            <label>Repeat the password
                <input type="password" name="admin_password_confirmation" minlength="12" required autocomplete="new-password">
            </label>
            <div class="login">
                You will log in as <strong>admin@admin.com</strong> with this password.
            </div>
            <button type="submit">Finish and open login</button>
        @endif
    </form>
</main>

<div id="loader" role="status" hidden>
    <img src="{{ versioned_asset('/default/loader.gif') }}" alt="">
    <div>{{ $step === 1 ? 'Creating database tables…' : 'Finishing setup…' }} Please do not close this page.</div>
</div>

<script>
    const loader = document.getElementById('loader');
    const button = document.querySelector('form button');
    document.querySelector('form').addEventListener('submit', () => {
        loader.hidden = false;
        button.disabled = true;
    });
    // Coming back with the browser's Back button restores the page as it was left.
    window.addEventListener('pageshow', () => {
        loader.hidden = true;
        button.disabled = false;
    });
</script>
</body>
</html>

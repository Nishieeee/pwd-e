@props([
    'code' => 'Error',
    'title' => 'Something went wrong',
    'message' => 'Please try again, or return to the home page.',
])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $code }} · {{ $title }} · PWD-E</title>
    <style>
        :root {
            color-scheme: light;
            --ink: #1A2840;
            --muted: #4B5D73;
            --brand: #244F73;
            --border: #B8D0E2;
            --surface: #F4F7FA;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 24px;
            background: var(--surface);
            color: var(--ink);
            font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif;
            line-height: 1.6;
        }
        main {
            width: 100%;
            max-width: 560px;
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 20px;
            padding: 32px;
            box-shadow: 0 12px 32px rgba(26, 40, 64, .08);
        }
        .brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-weight: 800;
            letter-spacing: .02em;
            color: var(--brand);
            margin-bottom: 24px;
        }
        .mark {
            display: grid;
            place-items: center;
            width: 40px;
            height: 40px;
            border-radius: 12px;
            background: var(--brand);
            color: #fff;
            font-size: 13px;
            font-weight: 800;
        }
        .code {
            display: inline-block;
            margin: 0 0 8px;
            padding: 4px 10px;
            border-radius: 999px;
            border: 1px solid var(--border);
            background: var(--surface);
            font-size: 12px;
            font-weight: 700;
            letter-spacing: .08em;
            text-transform: uppercase;
        }
        h1 { margin: 0 0 12px; font-size: 28px; line-height: 1.25; }
        p { margin: 0; color: var(--muted); }
        .actions { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 28px; }
        a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 44px;
            padding: 10px 18px;
            border-radius: 12px;
            border: 1px solid var(--brand);
            font-weight: 700;
            font-size: 14px;
            text-decoration: none;
            color: var(--brand);
            background: #fff;
        }
        a.primary { background: var(--brand); color: #fff; }
        a:focus-visible { outline: 3px solid #0EA5E9; outline-offset: 2px; }
        .footnote { margin-top: 24px; font-size: 12px; color: var(--muted); }
        @media (prefers-reduced-motion: reduce) {
            * { scroll-behavior: auto !important; transition: none !important; }
        }
    </style>
</head>
<body>
    <main>
        <div class="brand">
            <span class="mark" aria-hidden="true">PWD</span>
            <span>PWD-E</span>
        </div>

        <p class="code">{{ $code }}</p>
        <h1>{{ $title }}</h1>
        <p>{{ $message }}</p>

        <div class="actions">
            <a class="primary" href="{{ url('/') }}">Return home</a>
            <a href="{{ url('/jobs') }}">Browse jobs</a>
            <a href="{{ url('/login') }}">Sign in</a>
        </div>

        <p class="footnote">
            An accessibility-first job portal for persons with disabilities.
        </p>
    </main>
</body>
</html>

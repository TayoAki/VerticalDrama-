@props(['title', 'updated' => null, 'placeholder' => false])
@php
    /*
     * Headcanon's public text pages (/terms, /privacy, /support), in the web
     * landing page's colours (resources/css/landing.css). The styles are
     * inline, so the pages load even without a Vite build.
     *
     * $title is the heading, $updated when the text last changed, and
     * $placeholder whether the text still waits for review, which the page
     * then says up front.
     */
    $supportEmail = config('headcanon.support_email');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#000000">
    <title>{{ $title }} · Headcanon</title>
    <style>
        :root {
            --background: #000;
            --surface: #141414;
            --border: #262626;
            --text: #fff;
            --text-muted: #a3a3a3;
            --accent: #f2c14e;
            --on-accent: #000;
            color-scheme: dark;
        }

        * {
            box-sizing: border-box;
        }

        html,
        body {
            margin: 0;
            background: var(--background);
            color: var(--text);
            font-family: ui-sans-serif, system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
            line-height: 1.55;
        }

        .page {
            max-width: 42rem;
            margin: 0 auto;
            padding: max(24px, env(safe-area-inset-top)) 20px max(40px, env(safe-area-inset-bottom));
        }

        .brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            color: var(--text);
            font-weight: 800;
            text-decoration: none;
        }

        .brand__icon {
            display: grid;
            place-items: center;
            width: 32px;
            height: 32px;
            border-radius: 8px;
            background: var(--accent);
            color: var(--on-accent);
            font-size: 18px;
        }

        h1 {
            margin: 28px 0 4px;
            font-size: 30px;
            line-height: 1.2;
        }

        h2 {
            margin: 32px 0 8px;
            font-size: 19px;
        }

        p,
        li {
            color: var(--text-muted);
            font-size: 16px;
        }

        strong {
            color: var(--text);
        }

        a {
            color: var(--accent);
        }

        .updated {
            margin: 0;
            font-size: 14px;
        }

        .placeholder {
            margin: 20px 0 0;
            padding: 14px 16px;
            border: 1px solid var(--accent);
            border-radius: 12px;
            background: var(--surface);
            color: var(--text);
            font-size: 15px;
        }

        .notice {
            margin-top: 40px;
            padding: 14px 16px;
            border: 1px solid var(--border);
            border-radius: 12px;
            background: var(--surface);
        }

        .notice p {
            margin: 0;
            font-size: 14px;
        }

        .links {
            display: flex;
            flex-wrap: wrap;
            gap: 16px;
            margin-top: 24px;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <main class="page">
        <a class="brand" href="{{ url('/') }}"><span class="brand__icon" aria-hidden="true">H</span>Headcanon</a>

        <h1>{{ $title }}</h1>
        @if ($updated)
            <p class="updated">Last updated {{ $updated }}</p>
        @endif

        @if ($placeholder)
            <p class="placeholder" role="note">
                <strong>Placeholder text, not yet reviewed.</strong> This page is a draft written for the app's first
                build. It isn't legal advice, and Headcanon's owners must have it reviewed and completed (every
                [bracketed] part) before the app is released.
            </p>
        @endif

        {{ $slot }}

        <section class="notice" aria-label="Fan-fiction notice">
            <p>Unofficial fan work. Not affiliated with or endorsed by the rights holders. Made with AI. All characters are 18+.</p>
        </section>

        <nav class="links" aria-label="Headcanon pages">
            <a href="{{ url('/terms') }}">Terms of Use</a>
            <a href="{{ url('/privacy') }}">Privacy Policy</a>
            <a href="{{ url('/support') }}">Help</a>
            @if ($supportEmail)
                <a href="mailto:{{ $supportEmail }}">{{ $supportEmail }}</a>
            @endif
        </nav>
    </main>
</body>
</html>

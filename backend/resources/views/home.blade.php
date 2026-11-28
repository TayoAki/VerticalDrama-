@php
    /*
     * Headcanon's home page on the web (/), in the landing page's layout:
     * what Headcanon is, a button for each store whose URL is set, and the
     * fan-fiction notice.
     */
    $appStoreUrl = config('headcanon.app_links.app_store_url') ?: null;
    $playStoreUrl = config('headcanon.app_links.play_store_url') ?: null;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#000000">
    <title>Headcanon</title>
    <meta name="description" content="Fan-fiction short dramas: new stories with the characters you love, in episodes that end on a cliffhanger.">
    @vite(['resources/css/landing.css'])
</head>
<body>
    <main class="landing landing--home">
        <aside class="card" aria-labelledby="home-title">
            <span class="card__icon" aria-hidden="true">H</span>
            <h1 class="card__title" id="home-title">Headcanon</h1>
            <p class="card__body">Fan-fiction short dramas: new stories with the characters you love, in episodes that end on a cliffhanger.</p>
            @if ($appStoreUrl)
                <a class="card__cta" href="{{ $appStoreUrl }}">Download on the App Store</a>
            @endif
            @if ($playStoreUrl)
                <a class="card__cta" href="{{ $playStoreUrl }}">Get it on Google Play</a>
            @endif
        </aside>

        <footer class="notice">
            <p>Unofficial fan work. Not affiliated with or endorsed by the rights holders. Made with AI. All characters are 18+.</p>
        </footer>
    </main>
</body>
</html>

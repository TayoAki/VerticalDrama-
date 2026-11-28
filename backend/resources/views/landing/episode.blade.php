@php
    /**
     * The web landing page for one Episode link (flow 14).
     *
     * @var \App\Domain\Watching\LandingPage $page
     * @var \App\Models\Episode $episode
     * @var \App\Models\Series $series
     * @var \App\Domain\Links\Device $device
     * @var string $link
     * @var string $continueUrl
     * @var string|null $appStoreId
     * @var string|null $pixelId
     */
    $title = "{$series->title} · EP {$episode->number}: {$episode->title}";
    $posterUrl = $series->posterUrl();
    $onDesktop = $device === \App\Domain\Links\Device::Desktop;
    // On a phone, a playing Episode shows the card at its Cliffhanger; otherwise it shows straight away.
    $cardShown = ! $page->plays() || $onDesktop;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#000000">
    <title>{{ $title }} · Headcanon</title>
    <meta name="description" content="{{ $series->synopsis }}">
    <link rel="canonical" href="{{ $link }}">

    <meta property="og:site_name" content="Headcanon">
    <meta property="og:type" content="video.episode">
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:description" content="{{ $series->synopsis }}">
    <meta property="og:url" content="{{ $link }}">
    @if ($posterUrl)
        <meta property="og:image" content="{{ $posterUrl }}">
    @endif
    <meta name="twitter:card" content="summary_large_image">

    @if ($appStoreId)
        {{-- Safari's Smart App Banner: "Open" passes the Episode link to the installed app. --}}
        <meta name="apple-itunes-app" content="app-id={{ $appStoreId }}, app-argument={{ $link }}">
    @endif

    @vite(['resources/css/landing.css', 'resources/js/landing.js'])

    @if ($pixelId)
        {{-- Meta Pixel: PageView here; landing.js tracks ViewContent on play and Lead on the button. --}}
        <script>
            !function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?
            n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;
            n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;
            t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,
            document,'script','https://connect.facebook.net/en_US/fbevents.js');
            fbq('init', @js($pixelId));
            fbq('track', 'PageView');
        </script>
    @endif
</head>
<body>
    @if ($pixelId)
        <noscript><img height="1" width="1" style="display:none" alt="" src="https://www.facebook.com/tr?id={{ $pixelId }}&amp;ev=PageView&amp;noscript=1"></noscript>
    @endif

    <main @class(['landing', 'landing--desktop' => $onDesktop, 'landing--card' => $cardShown]) data-landing data-content-name="{{ $series->title }} · EP {{ $episode->number }}">
        <section class="player" aria-label="{{ $series->title }}, episode {{ $episode->number }}">
            @if ($page->plays())
                <video
                    class="player__video"
                    data-src="{{ $page->playlistUrl }}"
                    data-cliffhanger="{{ $episode->cliffhanger_at_seconds }}"
                    @if ($posterUrl) poster="{{ $posterUrl }}" @endif
                    playsinline
                    muted
                    autoplay
                    preload="auto"
                ></video>
                <button class="player__play" type="button" data-play hidden>Play</button>
                <button class="player__sound" type="button" data-sound>Tap for sound</button>
            @elseif ($posterUrl)
                <img class="player__poster" src="{{ $posterUrl }}" alt="">
            @endif

            <div class="player__caption">
                <p class="player__series">{{ $series->title }}</p>
                <p class="player__episode">EP {{ $episode->number }} · {{ $episode->title }}</p>
                <p class="player__tags">{{ $series->world }} fan fiction · {{ $series->trope->label() }}</p>
            </div>
        </section>

        <aside class="card" data-card aria-labelledby="continue-title" @if (! $cardShown) hidden @endif>
            <span class="card__icon" aria-hidden="true">H</span>
            <h1 class="card__title" id="continue-title">Continue watching</h1>
            <p class="card__body">
                @if ($page->plays())
                    Find out what happens next in {{ $series->title }} on Headcanon.
                @else
                    Episode {{ $episode->number }} of {{ $series->title }} continues on Headcanon.
                @endif
            </p>

            @if ($onDesktop)
                <x-qr-code :url="$link" />
                <p class="card__hint">Scan with your phone’s camera to keep watching.</p>
            @else
                <a class="card__cta" href="{{ $continueUrl }}" data-cta>Watch in the app</a>
            @endif
        </aside>

        <footer class="notice">
            <p>Unofficial fan work. Not affiliated with or endorsed by the rights holders. Made with AI. All characters are 18+.</p>
        </footer>
    </main>
</body>
</html>

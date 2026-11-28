/**
 * The web landing page (resources/views/landing/episode.blade.php). A Free
 * episode plays straight away, muted, from its signed HLS playlist, and stops
 * at its Cliffhanger, where the "Continue watching" card takes over. Safari
 * plays HLS itself; elsewhere hls.js does, loaded only when it's needed.
 *
 * With the Meta Pixel on the page, it tracks ViewContent on the first play and
 * Lead when the visitor heads for the app.
 */

const page = document.querySelector('[data-landing]');

if (page) {
    const card = page.querySelector('[data-card]');

    const track = (event) => window.fbq?.('track', event, { content_name: page.dataset.contentName });

    page.querySelector('[data-cta]')?.addEventListener('click', () => track('Lead'));

    const video = page.querySelector('video[data-src]');
    if (video) {
        playToCliffhanger(video, {
            play: page.querySelector('[data-play]'),
            sound: page.querySelector('[data-sound]'),
            showCard: () => {
                card.hidden = false;
                page.classList.add('landing--card', 'landing--stopped');
            },
            onFirstPlay: () => track('ViewContent'),
        });
    }
}

function playToCliffhanger(video, { play, sound, showCard, onFirstPlay }) {
    // A missing or zero Cliffhanger plays to the end instead.
    const cliffhanger = Number(video.dataset.cliffhanger) || Infinity;
    let stopped = false;
    let played = false;

    const stop = () => {
        if (stopped) {
            return;
        }
        stopped = true;
        video.pause();
        play.hidden = true;
        sound.hidden = true;
        showCard();
    };

    const start = () => {
        if (!stopped) {
            // Autoplay can be refused (iOS Low Power Mode, for one): offer a Play button.
            video.play().catch(() => {
                play.hidden = false;
            });
        }
    };

    // timeupdate fires only about four times a second, so check every frame while playing.
    const watchClock = () => {
        if (video.currentTime >= cliffhanger) {
            stop();
        } else if (!video.paused && !stopped) {
            requestAnimationFrame(watchClock);
        }
    };

    video.addEventListener('playing', () => {
        play.hidden = true;
        if (!played) {
            played = true;
            onFirstPlay();
        }
        requestAnimationFrame(watchClock);
    });
    video.addEventListener('pause', () => {
        play.hidden = stopped;
    });
    video.addEventListener('ended', stop);
    // If the video can't play, the card still lets the visitor continue in the app.
    video.addEventListener('error', stop);

    video.addEventListener('click', () => (video.paused ? start() : video.pause()));
    play.addEventListener('click', start);
    sound.addEventListener('click', () => {
        video.muted = !video.muted;
        sound.textContent = video.muted ? 'Tap for sound' : 'Mute';
        start();
    });

    attachSource(video, video.dataset.src, stop).then(start, stop);
}

async function attachSource(video, src, onFatalError) {
    if (video.canPlayType('application/vnd.apple.mpegurl')) {
        video.src = src;
        return;
    }

    const { default: Hls } = await import('hls.js/light');
    if (!Hls.isSupported()) {
        video.src = src;
        return;
    }

    const hls = new Hls();
    hls.on(Hls.Events.ERROR, (_event, data) => {
        if (data.fatal) {
            onFatalError();
        }
    });
    hls.loadSource(src);
    hls.attachMedia(video);
}

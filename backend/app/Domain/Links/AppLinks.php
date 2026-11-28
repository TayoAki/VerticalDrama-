<?php

declare(strict_types=1);

namespace App\Domain\Links;

use App\Models\Episode;
use App\Models\Series;

/**
 * How Headcanon links reach the app. Every Episode has one link,
 * `{APP_URL}/s/{slug}/e/{number}`: shared from the app, used in ads, and
 * opened by the app when it's installed (universal links on iOS, app links on
 * Android). Without the app, the same URL is the web landing page.
 *
 * The app link host (`APP_LINK_CTA_HOST`, optional) serves the same paths on
 * a second domain, so the landing page's iPhone button can be a universal
 * link: Safari opens one in the app only when it points at another domain.
 * Reaching that host in a browser means the app isn't installed.
 *
 * Reads `config('headcanon.app_links')`.
 */
final class AppLinks
{
    /** The paths the app opens, as the well-known files write them. */
    private const string EPISODE_PATHS = '/s/*';

    /** An Episode's link: its `share_url` and its web landing page. */
    public function episodeLink(Episode $episode): string
    {
        return rtrim((string) config('app.url'), '/').$this->episodePath($episode);
    }

    /**
     * Where the landing page's "Continue watching" button goes.
     *
     * - iPhone: the Episode on the app link host, which opens the app when
     *   it's installed and sends Safari on to the App Store when it isn't.
     *   Without that host, the App Store: Safari never opens a link to the
     *   page's own domain in the app, so a link back to the Episode would only
     *   reload the page. The Smart App Banner (`appStoreId`) offers "Open".
     * - Android: an intent that opens the Episode in the app when it's
     *   installed, and the Play Store page when it isn't.
     * - Desktop: the Episode's link (the page shows it as a QR code).
     *
     * Without a store URL, the Episode's link is the fallback.
     */
    public function continueUrl(Episode $episode, Device $device): string
    {
        $ctaHost = $this->config('cta_host');

        return match ($device) {
            Device::Ios => $ctaHost !== null
                ? "https://{$ctaHost}".$this->episodePath($episode)
                : $this->config('app_store_url') ?? $this->episodeLink($episode),
            Device::Android => $this->androidIntent($episode),
            Device::Desktop => $this->episodeLink($episode),
        };
    }

    /** Whether a request came in on the app link host. */
    public function isCtaHost(string $host): bool
    {
        $ctaHost = $this->config('cta_host');

        return $ctaHost !== null && strcasecmp($ctaHost, $host) === 0;
    }

    /**
     * Where an Episode link opened on the app link host sends the visitor,
     * who doesn't have the app: the store for their device, or the Episode's
     * landing page on a desktop or while the store URL isn't set.
     */
    public function notInstalledUrl(Series $series, int $number, Device $device): string
    {
        $landingPage = rtrim((string) config('app.url'), '/').self::path($series->slug, $number);

        return match ($device) {
            Device::Ios => $this->config('app_store_url') ?? $landingPage,
            Device::Android => $this->config('play_store_url') ?? $landingPage,
            Device::Desktop => $landingPage,
        };
    }

    /**
     * The numeric App Store id from the App Store URL, for Safari's Smart App
     * Banner. Null until the URL is set.
     */
    public function appStoreId(): ?string
    {
        return preg_match('/\/id(\d+)/', (string) $this->config('app_store_url'), $match) === 1 ? $match[1] : null;
    }

    /**
     * An Android intent URL for the app's own scheme, so Chrome opens the
     * Episode in the app without depending on verified app links, and goes to
     * the fallback (or Google Play itself) when the app isn't installed.
     */
    private function androidIntent(Episode $episode): string
    {
        $fallback = $this->config('play_store_url');

        // intent://s/{slug}/e/{number}#Intent;… is headcanon://s/{slug}/e/{number} in the app.
        return 'intent://'.ltrim($this->episodePath($episode), '/')
            .'#Intent;scheme='.$this->config('scheme')
            .';package='.$this->config('android_package')
            .($fallback === null ? '' : ';S.browser_fallback_url='.rawurlencode($fallback))
            .';end';
    }

    private function episodePath(Episode $episode): string
    {
        return self::path($episode->series->slug, $episode->number);
    }

    private static function path(string $slug, int $number): string
    {
        return "/s/{$slug}/e/{$number}";
    }

    /**
     * The apple-app-site-association file: which iOS app may open Episode
     * links. Null until the Apple Team ID is set.
     *
     * @return array<string, mixed>|null
     */
    public function appleAppSiteAssociation(): ?array
    {
        $teamId = $this->config('apple_team_id');
        if ($teamId === null) {
            return null;
        }

        return [
            'applinks' => [
                'details' => [
                    [
                        'appIDs' => ["{$teamId}.{$this->config('ios_bundle_id')}"],
                        'components' => [['/' => self::EPISODE_PATHS, 'comment' => 'Episode links: /s/{slug}/e/{number}']],
                    ],
                ],
            ],
        ];
    }

    /**
     * The assetlinks.json statement: which Android app, signed with which
     * certificates, may open this site's links. Null until a certificate
     * fingerprint is set.
     *
     * @return list<array<string, mixed>>|null
     */
    public function assetLinks(): ?array
    {
        $fingerprints = $this->androidCertFingerprints();
        if ($fingerprints === []) {
            return null;
        }

        return [
            [
                'relation' => ['delegate_permission/common.handle_all_urls'],
                'target' => [
                    'namespace' => 'android_app',
                    'package_name' => $this->config('android_package'),
                    'sha256_cert_fingerprints' => $fingerprints,
                ],
            ],
        ];
    }

    /**
     * The SHA-256 fingerprints from the comma-separated setting, in the
     * upper-case form Android compares.
     *
     * @return list<string>
     */
    private function androidCertFingerprints(): array
    {
        $listed = explode(',', (string) $this->config('android_sha256_cert_fingerprints'));

        return array_values(array_filter(array_map(fn (string $fingerprint) => strtoupper(trim($fingerprint)), $listed)));
    }

    /** A setting, with an empty string read as not set. */
    private function config(string $key): ?string
    {
        $value = config("headcanon.app_links.{$key}");

        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}

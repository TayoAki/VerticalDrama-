import type { Links } from './links';

/** The longest the first launch waits for Meta before opening as usual. */
const TIMEOUT_MS = 3000;

/**
 * Meta's deferred app link, through react-native-fbsdk-next's
 * `AppLink.fetchDeferredAppLink()`. Only builds with EXPO_PUBLIC_FACEBOOK_APP_ID
 * use it: app.config.ts adds the SDK's config plugin, with the App ID and
 * advertiser-id collection, only then.
 *
 * Meta matches the install to the ad by the advertiser id. On iOS that needs
 * App Tracking Transparency granted in both the Facebook app and this one,
 * which v1 never asks for, so expect deferred links mostly on Android.
 *
 * Any failure, or no answer within 3 seconds, counts as no link: the first
 * launch then opens as usual.
 */
export const metaDeferredLinks: Links = {
  async getDeferredLink() {
    // Loaded only here, so builds and tests without Meta never touch the native SDK.
    const { AppLink, Settings } = await import('react-native-fbsdk-next');
    Settings.initializeSDK();

    return Promise.race([
      AppLink.fetchDeferredAppLink().catch(() => null),
      new Promise<null>((resolve) => setTimeout(() => resolve(null), TIMEOUT_MS)),
    ]);
  },
};

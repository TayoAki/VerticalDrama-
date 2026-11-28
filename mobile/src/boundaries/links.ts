/**
 * Meta's deferred app link: the Episode link an ad pointed at, which Meta
 * hands to the first launch after someone installs the app from that ad.
 *
 * Links that open the app directly (universal links, Android app links and
 * the `headcanon://` scheme) need no boundary: Expo Router routes them to
 * `app/s/[slug]/e/[number].tsx` itself.
 */
export type Links = {
  /**
   * The deferred app link for this install, or null when there is none. Always
   * null when EXPO_PUBLIC_FACEBOOK_APP_ID is not set.
   */
  getDeferredLink(): Promise<string | null>;
};

/** Builds without a Facebook App ID: there is never a deferred link. */
export const noDeferredLinks: Links = {
  getDeferredLink: async () => null,
};

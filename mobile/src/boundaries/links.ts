/**
 * How the app was opened: universal links to /s/{slug}/e/{number} and Meta's
 * deferred app link after a fresh install. Not implemented yet: ticket 08 adds
 * the adapter and its fake, and may refine this shape.
 */
export type Links = {
  /** The URL that opened the app, if any. */
  getInitialUrl(): Promise<string | null>;
  /**
   * The Meta deferred app link on the first launch after installing from an ad.
   * Always null when EXPO_PUBLIC_FACEBOOK_APP_ID is not set.
   */
  getDeferredLink(): Promise<string | null>;
};

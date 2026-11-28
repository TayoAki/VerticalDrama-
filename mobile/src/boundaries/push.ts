/**
 * Push notifications (expo-notifications). Not implemented yet: ticket 09 adds
 * the adapter and its fake, and may refine this shape.
 */
export type PushPermission = 'granted' | 'denied' | 'undetermined';

export type Push = {
  getPermission(): Promise<PushPermission>;
  /** Shows the system prompt. Only call it after the primer sheet. */
  requestPermission(): Promise<PushPermission>;
  /** The Expo push token to send to PUT /push-tokens, or null without permission. */
  getToken(): Promise<string | null>;
  /**
   * Calls `listener` with the notification's URL (a Series or Episode) when the
   * Viewer taps one. Returns an unsubscribe function.
   */
  onNotificationOpened(listener: (url: string) => void): () => void;
};

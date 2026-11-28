/**
 * Push notifications: the OS permission, this device's Expo push token, and
 * the notifications the Viewer taps. The adapter is
 * `expo-notifications-push.ts`; tests use `test/fake-push.ts`.
 */

/**
 * Whether the app may notify. `undetermined` means the system prompt can
 * still be shown (on iOS only once, ever), so the app shows its primer first
 * and keeps the prompt for a Viewer who said yes to it.
 */
export type PushPermission = 'granted' | 'denied' | 'undetermined';

/**
 * A notification the Viewer tapped: its id, and the `data` the backend sent
 * with it (`series_slug` for a Series that went Live, `episode_id` for
 * "Your ending dropped").
 */
export type OpenedNotification = { id: string; data: Record<string, unknown> };

export type Push = {
  getPermission(): Promise<PushPermission>;
  /** Shows the system prompt. Only call it after the primer sheet. */
  requestPermission(): Promise<PushPermission>;
  /** The Expo push token to send to PUT /push-tokens, or null without permission (or offline). */
  getToken(): Promise<string | null>;
  /** The notification whose tap launched the app (a cold start), or null. */
  getLaunchNotification(): Promise<OpenedNotification | null>;
  /** Calls `listener` when the Viewer taps a notification while the app runs. Returns an unsubscribe function. */
  onNotificationOpened(listener: (notification: OpenedNotification) => void): () => void;
};

import { act } from '@testing-library/react-native';

import type { OpenedNotification, Push, PushPermission } from '@/boundaries/push';

/** The Expo push token the fake device has. */
export const FAKE_PUSH_TOKEN = 'ExponentPushToken[fake-device]';

/**
 * The OS's notifications for tests. The system prompt (`requestPermission`)
 * answers `answer` once, as iOS does, and changes the permission. Every
 * method is a jest.fn, so a test can check whether the prompt was shown.
 */
export function createFakePush({
  permission: initial = 'undetermined',
  answer = 'granted',
  launchNotification = null,
}: {
  /** The permission before the app asks: a fresh install is `undetermined`. */
  permission?: PushPermission;
  /** What the Viewer taps in the system prompt. */
  answer?: Exclude<PushPermission, 'undetermined'>;
  /** The notification whose tap launched the app. */
  launchNotification?: OpenedNotification | null;
} = {}) {
  let permission: PushPermission = initial;
  const listeners = new Set<(notification: OpenedNotification) => void>();

  return {
    getPermission: jest.fn(async () => permission),
    requestPermission: jest.fn(async () => {
      if (permission === 'undetermined') {
        permission = answer;
      }
      return permission;
    }),
    getToken: jest.fn(async () => (permission === 'granted' ? FAKE_PUSH_TOKEN : null)),
    getLaunchNotification: jest.fn(async () => launchNotification),
    onNotificationOpened: jest.fn((listener: (notification: OpenedNotification) => void) => {
      listeners.add(listener);
      return () => {
        listeners.delete(listener);
      };
    }),

    /** The Viewer taps a notification while the app is running. */
    async tap(notification: OpenedNotification) {
      await act(async () => {
        listeners.forEach((listener) => listener(notification));
      });
    },
  } satisfies Push & { tap: unknown };
}

export type FakePush = ReturnType<typeof createFakePush>;

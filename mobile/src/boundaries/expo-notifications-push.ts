import Constants from 'expo-constants';
import * as Notifications from 'expo-notifications';
import { AndroidImportance, IosAuthorizationStatus } from 'expo-notifications';
import { Platform } from 'react-native';

import type { OpenedNotification, Push, PushPermission } from './push';

/** Android shows pushes through a channel, and on Android 13+ the system prompt waits for one to exist. */
const ANDROID_CHANNEL_ID = 'default';

/**
 * The EAS project id the Expo push token is issued for, which `eas init`
 * writes to app.json (`extra.eas.projectId`, read by app.config.ts). EAS
 * builds also expose it as `easConfig.projectId`.
 */
function easProjectId(): string | null {
  const fromConfig: unknown = Constants.expoConfig?.extra?.eas?.projectId;
  if (typeof fromConfig === 'string' && fromConfig !== '') {
    return fromConfig;
  }
  return Constants.easConfig?.projectId ?? null;
}

function toPermission(status: Notifications.NotificationPermissionsStatus): PushPermission {
  if (status.granted || status.ios?.status === IosAuthorizationStatus.PROVISIONAL) {
    return 'granted';
  }
  // Android lets an app ask again after one refusal; iOS asks only once.
  return status.canAskAgain ? 'undetermined' : 'denied';
}

function toOpened(response: Notifications.NotificationResponse): OpenedNotification {
  const { identifier, content } = response.notification.request;
  return { id: identifier, data: (content.data ?? {}) as Record<string, unknown> };
}

/**
 * Push notifications through expo-notifications and Expo's push service.
 * Pushes that arrive while the app is open show as a banner too.
 */
export function createExpoNotificationsPush(): Push {
  Notifications.setNotificationHandler({
    handleNotification: async () => ({
      shouldShowBanner: true,
      shouldShowList: true,
      shouldPlaySound: false,
      shouldSetBadge: false,
    }),
  });

  let channel: Promise<unknown> | null = null;
  const ensureChannel = () =>
    Platform.OS === 'android'
      ? (channel ??= Notifications.setNotificationChannelAsync(ANDROID_CHANNEL_ID, {
          name: 'Headcanon',
          importance: AndroidImportance.DEFAULT,
        }))
      : Promise.resolve();

  return {
    async getPermission() {
      return toPermission(await Notifications.getPermissionsAsync());
    },

    async requestPermission() {
      await ensureChannel();
      return toPermission(
        await Notifications.requestPermissionsAsync({ ios: { allowAlert: true, allowSound: true, allowBadge: false } }),
      );
    },

    async getToken() {
      const projectId = easProjectId();
      if (projectId === null || !(await Notifications.getPermissionsAsync()).granted) {
        return null;
      }
      try {
        await ensureChannel();
        return (await Notifications.getExpoPushTokenAsync({ projectId })).data;
      } catch {
        // Offline, or no push credentials for this build: try again on the next launch.
        return null;
      }
    },

    async getLaunchNotification() {
      const response = Notifications.getLastNotificationResponse();
      return response && response.actionIdentifier === Notifications.DEFAULT_ACTION_IDENTIFIER
        ? toOpened(response)
        : null;
    },

    onNotificationOpened(listener) {
      const subscription = Notifications.addNotificationResponseReceivedListener((response) => {
        if (response.actionIdentifier === Notifications.DEFAULT_ACTION_IDENTIFIER) {
          listener(toOpened(response));
        }
      });
      return () => subscription.remove();
    },
  };
}

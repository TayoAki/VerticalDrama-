import { Platform } from 'react-native';

import type { Push } from '@/boundaries/push';
import type { ViewerApi } from '@/session/viewer-api';

/**
 * Sends this device's Expo push token to the backend (PUT /push-tokens), so
 * it gets the Viewer's pushes. Does nothing without permission.
 */
export async function registerDevice(push: Push, api: Pick<ViewerApi, 'registerPushToken'>): Promise<void> {
  const token = await push.getToken();
  if (token !== null) {
    await api.registerPushToken({ token, platform: Platform.OS === 'android' ? 'android' : 'ios' });
  }
}

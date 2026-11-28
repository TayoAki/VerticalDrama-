import { useCallback, useEffect, useState } from 'react';
import { AppState, Linking } from 'react-native';

import { usePush } from '@/boundaries/AppProviders';
import type { PushPermission } from '@/boundaries/push';
import { registerDevice } from '@/push/register-device';
import { useViewerApi } from '@/session/SessionProvider';

import { Row } from './Row';

/**
 * Notifications (flow 18): On or Off, as the phone allows. While the system
 * prompt is still unused, the row shows it (the Viewer asked from Settings,
 * so no primer) and registers the device. After that only the phone's own
 * settings can change it, so the row opens them, and reads the permission
 * again when the Viewer comes back to the app.
 */
export function NotificationsRow() {
  const push = usePush();
  const api = useViewerApi();
  const [permission, setPermission] = useState<PushPermission | null>(null);

  const read = useCallback(() => {
    push.getPermission().then(setPermission, () => {});
  }, [push]);

  useEffect(() => {
    read();
    const subscription = AppState.addEventListener('change', (state) => {
      if (state === 'active') {
        read();
      }
    });
    return () => subscription.remove();
  }, [read]);

  const change = async () => {
    if (permission !== 'undetermined') {
      await Linking.openSettings();
      return;
    }
    const answer = await push.requestPermission();
    setPermission(answer);
    if (answer === 'granted') {
      await registerDevice(push, api).catch(() => {});
    }
  };

  return (
    <Row
      label="Notifications"
      value={permission === null ? undefined : permission === 'granted' ? 'On' : 'Off'}
      hint="When a Series you’re waiting for goes Live, or your ending drops."
      external={permission !== 'undetermined'}
      onPress={change}
    />
  );
}

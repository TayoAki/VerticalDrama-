import { useRouter } from 'expo-router';
import { useCallback } from 'react';

import { usePush, useStorage } from '@/boundaries/AppProviders';
import { useViewerApi } from '@/session/SessionProvider';

import { registerDevice } from './register-device';

/** What the Viewer just did that a notification would follow up on. */
export type NotificationOffer = { reason: 'reminder'; seriesTitle: string } | { reason: 'ballot' };

/**
 * Call right after the Viewer sets a Reminder or casts a Ballot (flow 17).
 * The first time, while the system prompt can still be shown, it opens the
 * primer sheet, which shows the prompt only if the Viewer says yes. The
 * primer never comes back once shown, whatever the answer. With notifications
 * already on, it just makes sure the device is registered.
 */
export function useOfferNotifications() {
  const push = usePush();
  const storage = useStorage();
  const api = useViewerApi();
  const router = useRouter();

  return useCallback(
    (offer: NotificationOffer) => {
      async function offerOnce() {
        const permission = await push.getPermission();
        if (permission === 'granted') {
          await registerDevice(push, api);
          return;
        }
        if (permission === 'denied' || (await storage.getItem('notification_primer_shown'))) {
          return;
        }
        await storage.setItem('notification_primer_shown', 'true');
        router.push({
          pathname: '/notification-primer',
          params: offer.reason === 'reminder' ? { reason: 'reminder', series: offer.seriesTitle } : { reason: 'ballot' },
        });
      }

      // Notifications are a bonus: nothing the Viewer did depends on them.
      offerOnce().catch(() => {});
    },
    [push, storage, api, router],
  );
}

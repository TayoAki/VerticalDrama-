import { router } from 'expo-router';
import { useEffect, useRef } from 'react';

import { usePush } from '@/boundaries/AppProviders';
import type { OpenedNotification } from '@/boundaries/push';
import { useViewerApi } from '@/session/SessionProvider';

import { registerDevice } from './register-device';

/**
 * Keeps this device registered for pushes, and opens what a tapped push
 * points at. Renders nothing; `Root` mounts it once the Viewer is registered.
 *
 * - At launch, with notifications on, the device's token goes to the backend
 *   again, since a token can change and the backend forgets ones Expo reports
 *   unregistered.
 * - A tap that launched the app (cold start), or one while it runs, opens the
 *   Series page (`series_slug`) or For You at the Episode (`episode_id`).
 *   iOS can report a launching tap twice, so each notification opens once.
 */
export function PushNotifications() {
  const push = usePush();
  const api = useViewerApi();
  const opened = useRef(new Set<string>());

  useEffect(() => {
    push
      .getPermission()
      .then((permission) => (permission === 'granted' ? registerDevice(push, api) : undefined))
      .catch(() => {});
  }, [push, api]);

  useEffect(() => {
    let active = true;
    const open = (notification: OpenedNotification) => {
      if (!active || opened.current.has(notification.id)) {
        return;
      }
      opened.current.add(notification.id);
      openNotification(notification);
    };

    const stop = push.onNotificationOpened(open);
    push.getLaunchNotification().then(
      (launching) => launching && open(launching),
      () => {},
    );
    return () => {
      active = false;
      stop();
    };
  }, [push]);

  return null;
}

/** Where a push's `data` sends the Viewer. Anything else (an older app's push) is ignored. */
function openNotification({ data }: OpenedNotification) {
  const slug = data.series_slug;
  const episodeId = Number(data.episode_id);
  if (typeof slug === 'string' && slug !== '') {
    router.push({ pathname: '/series/[slug]', params: { slug } });
  } else if (Number.isInteger(episodeId) && episodeId > 0) {
    // It does `router.dismissTo(feedAt(id))` from over the tabs, wherever the Viewer is.
    router.push({ pathname: '/episode/[id]', params: { id: String(episodeId) } });
  }
}

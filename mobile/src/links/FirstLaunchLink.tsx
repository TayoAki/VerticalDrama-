import { router, useLocalSearchParams } from 'expo-router';
import { useEffect, useState, type ReactNode } from 'react';

import { useLinks, usePush, useStorage } from '@/boundaries/AppProviders';
import { Loading } from '@/components/LoadStates';

import { episodeLinkPath } from './episode-link';

/**
 * Wraps For You's cold open. On the first one after installing, it asks Meta
 * for a deferred app link before the feed loads: an Episode link opens that
 * Episode (through `/s/{slug}/e/{number}`) instead of episode 1, and anything
 * else lets For You open as usual. It asks once per install, and not at all
 * when For You opens at an Episode, because a link that opened the app wins,
 * or when a tapped push launched the app. In both cases it asks on the next
 * cold open instead.
 */
export function FirstLaunchLink({ children }: { children: ReactNode }) {
  const { from_episode: fromEpisode } = useLocalSearchParams<{ from_episode?: string }>();
  const links = useLinks();
  const push = usePush();
  const storage = useStorage();
  const [checked, setChecked] = useState(false);

  useEffect(() => {
    if (fromEpisode) {
      return;
    }
    let cancelled = false;

    async function deferredEpisodePath(): Promise<string | null> {
      if (await storage.getItem('deferred_link_checked')) {
        return null;
      }
      // A tapped push that launched the app wins too: `PushNotifications` opens it.
      if (await push.getLaunchNotification()) {
        return null;
      }
      const link = await links.getDeferredLink();
      await storage.setItem('deferred_link_checked', 'true');
      return link ? episodeLinkPath(link) : null;
    }

    // Whatever goes wrong, the cold open goes ahead.
    deferredEpisodePath()
      .catch(() => null)
      .then((path) => {
        if (cancelled) {
          return;
        }
        if (path) {
          router.push(path);
        } else {
          setChecked(true);
        }
      });

    return () => {
      cancelled = true;
    };
  }, [fromEpisode, links, push, storage]);

  return fromEpisode || checked ? children : <Loading />;
}

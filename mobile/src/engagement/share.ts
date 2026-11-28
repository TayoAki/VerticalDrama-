import { Share } from 'react-native';

import type { FeedItem } from '@/api/types';

/**
 * Opens the native share sheet for a feed item (flow 13). The copy names the
 * exact Episode ("Miss Malfoid · EP 3"), and the message ends with its
 * `share_url`, which opens that Episode in the app, or on the web landing
 * page for someone without it.
 *
 * The link goes in `message` rather than `url`, which only iOS reads, so it
 * reaches every app the same way on both platforms.
 */
export function shareEpisode(item: FeedItem): void {
  const name = `${item.series.title} · EP ${item.episode.number}`;
  Share.share(
    { title: name, message: `Watch ${name} on Headcanon ${item.share_url}` },
    // The email subject on iOS, and the chooser's title on Android.
    { subject: name, dialogTitle: name },
  ).catch(() => {
    // Nothing to tell the Viewer: the sheet just didn't open.
  });
}

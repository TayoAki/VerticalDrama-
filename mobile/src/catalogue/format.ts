import type { SeriesCard, Timestamp } from '@/api/types';

/** A Drop date as the Viewer's calendar shows it, e.g. "Jan 15". */
export function formatDropDate(dropsAt: Timestamp): string {
  return new Date(dropsAt).toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
}

/** "Live" or "Coming soon · Jan 15", for a Series card. */
export function availability(series: Pick<SeriesCard, 'status' | 'drops_at'>): string {
  if (series.status === 'live') {
    return 'Live';
  }
  return series.drops_at ? `Coming soon · ${formatDropDate(series.drops_at)}` : 'Coming soon';
}

export function episodeCount(count: number): string {
  return count === 1 ? '1 episode' : `${count} episodes`;
}

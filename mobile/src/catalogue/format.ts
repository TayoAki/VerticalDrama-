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

/**
 * When something drops, as a person would say it: "today", "tomorrow", "in 3
 * days" within the week, else the date ("Jan 15"). Days are the Viewer's
 * calendar days.
 */
export function formatWhenItDrops(dropsAt: Timestamp, now: Date = new Date()): string {
  const day = (at: Date) => new Date(at.getFullYear(), at.getMonth(), at.getDate()).getTime();
  const days = Math.round((day(new Date(dropsAt)) - day(now)) / (24 * 60 * 60 * 1000));
  if (days <= 0) {
    return 'today';
  }
  if (days === 1) {
    return 'tomorrow';
  }
  return days < 7 ? `in ${days} days` : formatDropDate(dropsAt);
}

export function episodeCount(count: number): string {
  return count === 1 ? '1 episode' : `${count} episodes`;
}

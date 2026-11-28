import type { Timestamp } from '@/api/types';

/** A date in full, as the Subscription screen shows it, e.g. "December 8, 2026". */
export function formatLongDate(at: Timestamp): string {
  return new Date(at).toLocaleDateString('en-US', { month: 'long', day: 'numeric', year: 'numeric' });
}

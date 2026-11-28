import { createContext, useCallback, useContext, useMemo, useState, type ReactNode } from 'react';

import type { SeriesCard } from '@/api/types';
import { useViewerApi } from '@/session/SessionProvider';

type Reminders = {
  /** What the API last answered for each Series the Viewer changed, by id. */
  changed: ReadonlyMap<number, boolean>;
  set: (seriesId: number, reminded: boolean) => Promise<boolean>;
};

const RemindersContext = createContext<Reminders | null>(null);

/**
 * Keeps each Series' Reminder as the Viewer last set it, for every screen, so
 * a Discover card and the Series page agree without loading again.
 */
export function RemindersProvider({ children }: { children: ReactNode }) {
  const api = useViewerApi();
  const [changed, setChanged] = useState<ReadonlyMap<number, boolean>>(new Map());

  const set = useCallback(
    async (seriesId: number, reminded: boolean) => {
      const answer = reminded ? await api.setReminder(seriesId) : await api.removeReminder(seriesId);
      setChanged((current) => new Map(current).set(seriesId, answer.reminded));
      return answer.reminded;
    },
    [api],
  );

  const value = useMemo(() => ({ changed, set }), [changed, set]);
  return <RemindersContext.Provider value={value}>{children}</RemindersContext.Provider>;
}

/**
 * Whether the Viewer has a Reminder on the Series, and a way to set or remove
 * it. `set` resolves to what the API answered: a Live Series gets none.
 */
export function useReminder(series: Pick<SeriesCard, 'id' | 'reminded'>) {
  const reminders = useContext(RemindersContext);
  if (!reminders) {
    throw new Error('Render inside <RemindersProvider>.');
  }
  const { changed, set } = reminders;
  return {
    reminded: changed.get(series.id) ?? series.reminded,
    set: useCallback((reminded: boolean) => set(series.id, reminded), [set, series.id]),
  };
}

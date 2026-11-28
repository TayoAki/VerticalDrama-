import { createContext, useCallback, useContext, useMemo, useRef, useState, type ReactNode } from 'react';

import type { FeedItem, LikeResponse, SeriesCard } from '@/api/types';
import { useViewerApi } from '@/session/SessionProvider';

type Change<Value> = (key: number, start: Value, next: Value, send: () => Promise<Value>) => void;

/**
 * Values the Viewer changes with an API call, by key. A change shows at once,
 * then settles on what the API answers, or, if the call fails, goes back to
 * the last value the API confirmed (or `start`, what the screen was given).
 * Only the latest change to a key settles it, so quick taps can't flicker.
 */
function useOptimistic<Value>(): [ReadonlyMap<number, Value>, Change<Value>] {
  const [shown, setShown] = useState<ReadonlyMap<number, Value>>(() => new Map());
  const confirmed = useRef(new Map<number, Value>());
  const latest = useRef(new Map<number, object>());

  const change = useCallback<Change<Value>>((key, start, next, send) => {
    const call = {};
    latest.current.set(key, call);
    if (!confirmed.current.has(key)) {
      confirmed.current.set(key, start);
    }
    const show = (value: Value) => setShown((was) => new Map(was).set(key, value));
    show(next);
    send().then(
      (answer) => {
        confirmed.current.set(key, answer);
        if (latest.current.get(key) === call) {
          show(answer);
        }
      },
      () => {
        if (latest.current.get(key) === call) {
          show(confirmed.current.get(key) as Value);
        }
      },
    );
  }, []);

  return [shown, change];
}

type Engagement = {
  likes: ReadonlyMap<number, LikeResponse>;
  changeLike: Change<LikeResponse>;
  saves: ReadonlyMap<number, boolean>;
  changeSave: Change<boolean>;
};

const EngagementContext = createContext<Engagement | null>(null);

/**
 * Remembers the likes and saves the Viewer makes in the feed, over what the
 * feed loaded, so every page of a Series shows the same saved state and a
 * page shows its like again after swiping away from it and back.
 */
export function EngagementProvider({ children }: { children: ReactNode }) {
  const [likes, changeLike] = useOptimistic<LikeResponse>();
  const [saves, changeSave] = useOptimistic<boolean>();
  const value = useMemo(() => ({ likes, changeLike, saves, changeSave }), [likes, changeLike, saves, changeSave]);

  return <EngagementContext.Provider value={value}>{children}</EngagementContext.Provider>;
}

function useEngagement(): Engagement {
  const engagement = useContext(EngagementContext);
  if (!engagement) {
    throw new Error('Render inside <EngagementProvider>.');
  }
  return engagement;
}

/** A feed item's like count and whether the Viewer likes it, with `toggle` to like or unlike it. */
export function useLike(item: FeedItem) {
  const api = useViewerApi();
  const { likes, changeLike } = useEngagement();
  const id = item.episode.id;
  const start = { liked: item.liked, like_count: item.like_count };
  const { liked, like_count } = likes.get(id) ?? start;

  const toggle = () => {
    const next = liked
      ? { liked: false, like_count: Math.max(0, like_count - 1) }
      : { liked: true, like_count: like_count + 1 };
    changeLike(id, start, next, () => (next.liked ? api.likeEpisode(id) : api.unlikeEpisode(id)));
  };

  return { liked, likeCount: like_count, toggle };
}

/**
 * Whether a Series is in the Viewer's My List, with `toggle` to save or
 * remove it. `toggle` returns whether the Series is now saved.
 */
export function useSaved(series: SeriesCard) {
  const api = useViewerApi();
  const { saves, changeSave } = useEngagement();
  const saved = saves.get(series.id) ?? series.saved;

  const toggle = () => {
    const next = !saved;
    changeSave(series.id, series.saved, next, async () => {
      const answer = next ? await api.saveToMyList(series.id) : await api.removeFromMyList(series.id);
      return answer.saved;
    });
    return next;
  };

  return { saved, toggle };
}

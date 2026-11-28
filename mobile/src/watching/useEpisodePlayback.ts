import { useCallback, useEffect, useRef, useState } from 'react';

import { ApiError } from '@/api/client';
import type { CutKind, FeedItem, Playback } from '@/api/types';
import { usePlayer } from '@/boundaries/AppProviders';
import { useViewerApi } from '@/session/SessionProvider';

/** Progress is saved every this many seconds of playback, and on pause and at the end. */
const PROGRESS_INTERVAL_SECONDS = 5;

/** The active feed item's playback, as the page shows it. */
export type EpisodePlayback =
  | { state: 'loading' }
  | {
      state: 'ready';
      playback: Playback;
      /** Plays the other Cut from the same moment, and saves it as the Viewer's preferred Cut. */
      switchCut: (cut: CutKind) => void;
    }
  | { state: 'locked' }
  | { state: 'unavailable' }
  | { state: 'failed'; retry: () => void };

type Settled = { state: 'ready'; playback: Playback } | { state: 'locked' } | { state: 'unavailable' } | { state: 'failed' };

/** Saves the Viewer's position in the loaded Episode, unless it was just saved. */
type Progress = { save(completed: boolean): void };

function settle(error: unknown): Settled {
  if (error instanceof ApiError && error.status === 402) {
    return { state: 'locked' };
  }
  if (error instanceof ApiError && error.status === 404) {
    return { state: 'unavailable' };
  }
  return { state: 'failed' };
}

/**
 * Plays the active feed item in the app's one player. A granted Episode's
 * playback URL is fetched (or taken from the prefetch made while the Viewer
 * watched the item before it), loaded at the Resume point (or at its
 * Cliffhanger, with `startAt`) and played while `playing` is true. A Locked
 * or unavailable item never asks for playback.
 *
 * Progress is saved every 5 seconds of playback, on pause, on leaving the
 * item and, as completed, at its end, when `onEnd` is called too.
 *
 * `switchCut` (on the ready state) loads the other Cut at the player's
 * position and saves it with PATCH /me. Later Episodes, and the prefetch,
 * ask for that Cut by name until the save has gone through.
 */
export function useEpisodePlayback({
  item,
  next,
  visit,
  startAt = 'resume',
  playing,
  onEnd,
}: {
  item: FeedItem | undefined;
  next: FeedItem | undefined;
  /** Changes each time the Viewer lands on an item, so coming back to one starts it afresh. */
  visit: number;
  /** Where this visit starts: the Resume point, or the Episode's Cliffhanger (back from the paywall). */
  startAt?: 'resume' | 'cliffhanger';
  playing: boolean;
  onEnd: () => void;
}): EpisodePlayback {
  const api = useViewerApi();
  const player = usePlayer();
  const prefetched = useRef(new Map<number, Promise<Playback>>());
  const progress = useRef<Progress | null>(null);
  // Where the loaded source started, which needs no saving.
  const loadedAt = useRef(0);
  const latestOnEnd = useRef(onEnd);
  const [attempt, setAttempt] = useState(0);
  const [settled, setSettled] = useState<{ visit: number; attempt: number; result: Settled } | null>(null);
  const retry = useCallback(() => setAttempt((count) => count + 1), []);
  const [switching, setSwitching] = useState<{ cut: CutKind; visit: number; attempt: number } | null>(null);
  const switchCut = useCallback((cut: CutKind) => setSwitching({ cut, visit, attempt }), [visit, attempt]);
  // The Cut the Viewer just switched to, asked for by name until PATCH /me has saved it.
  const chosenCut = useRef<CutKind | undefined>(undefined);

  const episodeId = item?.episode.id;
  const access = item?.episode.access;
  const nextId = next?.episode.access === 'granted' ? next.episode.id : undefined;

  useEffect(() => {
    latestOnEnd.current = onEnd;
  });

  const fetchPlayback = useCallback(
    (id: number) => {
      const cut = chosenCut.current;
      return cut ? api.startPlayback(id, { cut }) : api.startPlayback(id);
    },
    [api],
  );

  const prefetch = useCallback(
    (id: number) => {
      const pending = fetchPlayback(id);
      // A failed prefetch is dropped, so reaching that item asks again.
      pending.catch(() => {
        if (prefetched.current.get(id) === pending) {
          prefetched.current.delete(id);
        }
      });
      prefetched.current.set(id, pending);
    },
    [fetchPlayback],
  );

  // Fetch the active Episode's playback and load it into the player.
  useEffect(() => {
    if (episodeId === undefined || access !== 'granted') {
      return;
    }
    let cancelled = false;
    const pending = prefetched.current.get(episodeId) ?? fetchPlayback(episodeId);
    prefetched.current.delete(episodeId);
    pending.then(
      (playback) => {
        if (cancelled) {
          return;
        }
        loadedAt.current = startAt === 'cliffhanger' ? playback.cliffhanger_at_seconds : playback.resume_at_seconds;
        player.load({ url: playback.url, startAtSeconds: loadedAt.current });
        setSettled({ visit, attempt, result: { state: 'ready', playback } });
      },
      (error: unknown) => {
        if (!cancelled) {
          setSettled({ visit, attempt, result: settle(error) });
        }
      },
    );
    return () => {
      cancelled = true;
    };
  }, [fetchPlayback, player, episodeId, access, visit, attempt, startAt]);

  // Fetch the next Episode's playback ahead, so swiping to it starts at once.
  useEffect(() => {
    if (nextId !== undefined && !prefetched.current.has(nextId)) {
      prefetch(nextId);
    }
  }, [prefetch, nextId]);

  // Switch the loaded Episode to the other Cut at the same moment (flow 3) and
  // save the choice on the Viewer. If that Cut can't load, the current one plays on.
  useEffect(() => {
    if (!switching || switching.visit !== visit || switching.attempt !== attempt || episodeId === undefined) {
      return;
    }
    let cancelled = false;
    const { cut } = switching;
    api.startPlayback(episodeId, { cut }).then(
      (playback) => {
        if (cancelled) {
          return;
        }
        chosenCut.current = cut;
        loadedAt.current = player.getPosition();
        player.load({ url: playback.url, startAtSeconds: loadedAt.current });
        setSettled({ visit, attempt, result: { state: 'ready', playback } });
        setSwitching(null);
        // What was fetched ahead is in the old Cut.
        prefetched.current.clear();
        if (nextId !== undefined) {
          prefetch(nextId);
        }
        api.updateMe({ preferred_cut: cut }).then(
          // From now on the API plays the Viewer's preferred Cut by itself.
          () => {
            if (chosenCut.current === cut) {
              chosenCut.current = undefined;
            }
          },
          () => {},
        );
      },
      () => {
        if (!cancelled) {
          setSwitching(null);
        }
      },
    );
    return () => {
      cancelled = true;
    };
  }, [api, player, prefetch, episodeId, nextId, visit, attempt, switching]);

  let current: EpisodePlayback = { state: 'loading' };
  if (access === 'locked' || access === 'unavailable') {
    current = { state: access };
  } else if (settled && settled.visit === visit && settled.attempt === attempt) {
    const { result } = settled;
    current =
      result.state === 'failed' ? { state: 'failed', retry } : result.state === 'ready' ? { ...result, switchCut } : result;
  }
  const ready = current.state === 'ready' ? current.playback : null;

  // While the Episode is loaded: save progress, and hear when it ends.
  useEffect(() => {
    if (!ready || episodeId === undefined) {
      return;
    }
    let lastSaved = Math.floor(loadedAt.current);
    let ended = false;
    const save = (completed: boolean) => {
      const seconds = Math.floor(player.getPosition());
      if (!completed && (ended || seconds === lastSaved)) {
        return;
      }
      lastSaved = seconds;
      api.saveProgress(episodeId, { position_seconds: seconds, completed }).catch(() => {});
    };
    progress.current = { save };

    const stopTimeUpdates = player.onTimeUpdate((seconds) => {
      if (Math.abs(seconds - lastSaved) >= PROGRESS_INTERVAL_SECONDS) {
        save(false);
      }
    });
    const stopEnd = player.onEnd(() => {
      save(true);
      ended = true;
      latestOnEnd.current();
    });
    return () => {
      stopTimeUpdates();
      stopEnd();
      // Leaving the item: stop it, and remember where the Viewer left it.
      player.pause();
      save(false);
      progress.current = null;
    };
  }, [api, player, ready, episodeId]);

  // Play while the feed is on screen and the Viewer hasn't paused.
  useEffect(() => {
    if (!ready) {
      return;
    }
    if (playing) {
      player.play();
    } else {
      player.pause();
      progress.current?.save(false);
    }
  }, [player, ready, playing]);

  return current;
}

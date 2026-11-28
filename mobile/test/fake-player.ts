import { act } from '@testing-library/react-native';

import type { Player, PlayerSource } from '@/boundaries/player';

/**
 * A player with no video. Tests drive it the way the video would
 * (`await emitTimeUpdate(…)`, `await emitEnd()`) and check what the app asked
 * of it: `load`, `play` and `pause` are jest.fns, `source` is what was loaded
 * last and `isPlaying()` says whether it is playing now.
 */
export function createFakePlayer() {
  let source: PlayerSource | null = null;
  let position = 0;
  let playing = false;
  const timeListeners = new Set<(seconds: number) => void>();
  const endListeners = new Set<() => void>();

  return {
    load: jest.fn((next: PlayerSource) => {
      source = next;
      position = next.startAtSeconds;
      playing = false;
    }),
    play: jest.fn(() => {
      playing = true;
    }),
    pause: jest.fn(() => {
      playing = false;
    }),
    getPosition: () => position,
    onTimeUpdate(listener: (seconds: number) => void) {
      timeListeners.add(listener);
      return () => {
        timeListeners.delete(listener);
      };
    },
    onEnd(listener: () => void) {
      endListeners.add(listener);
      return () => {
        endListeners.delete(listener);
      };
    },
    Surface: () => null,

    get source() {
      return source;
    },
    isPlaying: () => playing,
    /** Plays on to `seconds`, as the video's periodic time update would report. */
    async emitTimeUpdate(seconds: number) {
      position = seconds;
      // RNTL's act is async only; an act left unawaited breaks the next render.
      await act(() => timeListeners.forEach((listener) => listener(seconds)));
    },
    /** The video reaches its end (at the current position unless `atSeconds` is given). */
    async emitEnd(atSeconds = position) {
      position = atSeconds;
      playing = false;
      await act(() => endListeners.forEach((listener) => listener()));
    },
  } satisfies Player & Record<string, unknown>;
}

export type FakePlayer = ReturnType<typeof createFakePlayer>;

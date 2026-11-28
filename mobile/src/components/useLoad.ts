import { useCallback, useEffect, useState } from 'react';

export type Load<T> =
  | { state: 'loading' }
  | { state: 'failed'; error: unknown; retry: () => void }
  | { state: 'ready'; data: T };

type Settled<T> = { state: 'failed'; error: unknown } | { state: 'ready'; data: T };

/**
 * Runs `load` when the screen mounts (and again whenever `load` changes),
 * and lets a failed load be retried. Pass a `useCallback`-stable function.
 */
export function useLoad<T>(load: () => Promise<T>): Load<T> {
  const [attempt, setAttempt] = useState(0);
  const [settled, setSettled] = useState<{ load: () => Promise<T>; attempt: number; result: Settled<T> } | null>(
    null,
  );
  const retry = useCallback(() => setAttempt((count) => count + 1), []);

  useEffect(() => {
    let cancelled = false;
    const settle = (result: Settled<T>) => {
      if (!cancelled) {
        setSettled({ load, attempt, result });
      }
    };
    load().then(
      (data) => settle({ state: 'ready', data }),
      (error: unknown) => settle({ state: 'failed', error }),
    );
    return () => {
      cancelled = true;
    };
  }, [load, attempt]);

  // A result from an earlier `load` or attempt means the current one is still running.
  if (settled === null || settled.load !== load || settled.attempt !== attempt) {
    return { state: 'loading' };
  }
  return settled.result.state === 'failed' ? { ...settled.result, retry } : settled.result;
}

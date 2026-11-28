import type { Links } from '@/boundaries/links';

/**
 * A stand-in for Meta's deferred app link: `deferredLink` is what Meta would
 * hand the app for this install (null when the install didn't come from an
 * ad). `getDeferredLink` is a jest.fn, so a test can check it was asked.
 */
export function createFakeLinks({ deferredLink = null }: { deferredLink?: string | null } = {}) {
  return {
    getDeferredLink: jest.fn(async () => deferredLink),
  } satisfies Links;
}

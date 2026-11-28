import { renderRouter } from 'expo-router/testing-library';

import type { Boundaries } from '@/boundaries/AppProviders';
import { createMemoryStorage } from '@/boundaries/storage';
import { Root } from '@/Root';

import { createFakeAppleSignIn } from './fake-apple-sign-in';
import { createFakeLinks } from './fake-links';
import { createFakePlayer } from './fake-player';
import { createFakePurchases } from './fake-purchases';
import { createFakePush } from './fake-push';
import { createFakeApi } from './fakes';

type RenderAppOptions = Partial<Boundaries> & {
  /** The route to open, e.g. '/discover'. Defaults to the For You tab. */
  initialUrl?: string;
};

/**
 * Renders the whole app (the real routes in `app/`) with fake boundaries.
 * Pass a fake to control or inspect it; anything left out gets a fresh one.
 * Pass the same `storage` and `api` to a second call to simulate a relaunch.
 */
export async function renderApp({ initialUrl = '/', ...overrides }: RenderAppOptions = {}) {
  const boundaries = {
    api: createFakeApi(),
    storage: createMemoryStorage(),
    player: createFakePlayer(),
    purchases: createFakePurchases(),
    links: createFakeLinks(),
    appleSignIn: createFakeAppleSignIn(),
    push: createFakePush(),
    ...overrides,
  };

  const result = await renderRouter(
    {
      appDir: 'app',
      overrides: { _layout: () => <Root boundaries={boundaries} /> },
    },
    { initialUrl },
  );

  return { ...result, ...boundaries };
}

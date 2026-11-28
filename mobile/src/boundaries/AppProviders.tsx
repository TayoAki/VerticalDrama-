import { createContext, useContext, useMemo, type ReactNode } from 'react';

import { createApiClient, type ApiClient } from '@/api/client';

import { createExpoVideoPlayer } from './expo-video-player';
import type { Links } from './links';
import type { Player } from './player';
import type { Purchases } from './purchases';
import type { Push } from './push';
import { secureStorage, type Storage } from './storage';

/** Everything outside the app that it talks to. Tests swap each one for a fake. */
export type Boundaries = {
  api: ApiClient;
  storage: Storage;
  purchases: Purchases;
  player: Player;
  push: Push;
  links: Links;
};

const BoundariesContext = createContext<Partial<Boundaries> | null>(null);

function createDefaultApi(): ApiClient {
  const baseUrl = process.env.EXPO_PUBLIC_API_URL;
  if (!baseUrl) {
    throw new Error('EXPO_PUBLIC_API_URL is not set. Copy mobile/.env.example to mobile/.env.');
  }
  return createApiClient({ baseUrl });
}

let appPlayer: Player | null = null;

/** The app's one video player, created the first time it's needed. */
function defaultPlayer(): Player {
  appPlayer ??= createExpoVideoPlayer();
  return appPlayer;
}

/**
 * Provides every boundary to the app: the real adapter unless `overrides`
 * supplies one. Purchases, push and links have no real adapter yet.
 */
export function AppProviders({ overrides = {}, children }: { overrides?: Partial<Boundaries>; children: ReactNode }) {
  const boundaries = useMemo(
    () => ({
      ...overrides,
      api: overrides.api ?? createDefaultApi(),
      storage: overrides.storage ?? secureStorage,
      player: overrides.player ?? defaultPlayer(),
    }),
    [overrides],
  );

  return <BoundariesContext.Provider value={boundaries}>{children}</BoundariesContext.Provider>;
}

function useBoundary<Name extends keyof Boundaries>(name: Name): Boundaries[Name] {
  const boundaries = useContext(BoundariesContext);
  if (!boundaries) {
    throw new Error('Render inside <AppProviders>.');
  }
  const boundary = boundaries[name];
  if (!boundary) {
    throw new Error(`There is no ${name} adapter yet. Pass one to <AppProviders overrides>.`);
  }
  return boundary as Boundaries[Name];
}

/** The raw API client. Screens use `useViewerApi()` instead, which handles the token. */
export const useApi = () => useBoundary('api');
export const useStorage = () => useBoundary('storage');
export const usePurchases = () => useBoundary('purchases');
export const usePlayer = () => useBoundary('player');
export const usePush = () => useBoundary('push');
export const useLinks = () => useBoundary('links');

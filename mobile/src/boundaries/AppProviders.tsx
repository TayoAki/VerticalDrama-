import { createContext, useContext, useMemo, type ReactNode } from 'react';
import { Platform } from 'react-native';

import { createApiClient, type ApiClient } from '@/api/client';

import { noAppleSignIn, type AppleSignIn } from './apple-sign-in';
import { expoAppleSignIn } from './expo-apple-sign-in';
import { createExpoNotificationsPush } from './expo-notifications-push';
import { createExpoVideoPlayer } from './expo-video-player';
import { noDeferredLinks, type Links } from './links';
import { metaDeferredLinks } from './meta-deferred-links';
import type { Player } from './player';
import type { Purchases } from './purchases';
import type { Push } from './push';
import { createRevenueCatPurchases } from './revenuecat-purchases';
import { secureStorage, type Storage } from './storage';

/** Everything outside the app that it talks to. Tests swap each one for a fake. */
export type Boundaries = {
  api: ApiClient;
  storage: Storage;
  purchases: Purchases;
  player: Player;
  push: Push;
  links: Links;
  appleSignIn: AppleSignIn;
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

let appPurchases: Purchases | null = null;

/** RevenueCat with this platform's public SDK key, created the first time it's needed. */
function defaultPurchases(): Purchases {
  appPurchases ??= createRevenueCatPurchases({
    apiKey:
      Platform.OS === 'android'
        ? process.env.EXPO_PUBLIC_REVENUECAT_ANDROID_KEY
        : process.env.EXPO_PUBLIC_REVENUECAT_IOS_KEY,
  });
  return appPurchases;
}

let appPush: Push | null = null;

/** expo-notifications, set up the first time it's needed. */
function defaultPush(): Push {
  appPush ??= createExpoNotificationsPush();
  return appPush;
}

/** Meta's deferred app link when the build has a Facebook App ID, else none. */
function defaultLinks(): Links {
  return process.env.EXPO_PUBLIC_FACEBOOK_APP_ID ? metaDeferredLinks : noDeferredLinks;
}

/**
 * Provides every boundary to the app: the real adapter unless `overrides`
 * supplies one.
 */
export function AppProviders({ overrides = {}, children }: { overrides?: Partial<Boundaries>; children: ReactNode }) {
  const boundaries = useMemo(
    () => ({
      ...overrides,
      api: overrides.api ?? createDefaultApi(),
      storage: overrides.storage ?? secureStorage,
      player: overrides.player ?? defaultPlayer(),
      purchases: overrides.purchases ?? defaultPurchases(),
      links: overrides.links ?? defaultLinks(),
      // Sign in with Apple exists on iOS only.
      appleSignIn: overrides.appleSignIn ?? (Platform.OS === 'ios' ? expoAppleSignIn : noAppleSignIn),
      push: overrides.push ?? defaultPush(),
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
export const useAppleSignIn = () => useBoundary('appleSignIn');

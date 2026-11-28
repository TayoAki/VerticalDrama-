import { useCallback, useState } from 'react';
import { Platform } from 'react-native';

import type { Viewer } from '@/api/types';
import { usePurchases } from '@/boundaries/AppProviders';
import { useSession } from '@/session/SessionProvider';

/** The store that bills Plus on this device. */
export const STORE_NAME = Platform.OS === 'android' ? 'Google Play' : 'the App Store';

/** The store's own subscriptions page, for when RevenueCat has no management URL. */
export const STORE_SUBSCRIPTIONS_URL =
  Platform.OS === 'android'
    ? 'https://play.google.com/store/account/subscriptions'
    : 'https://apps.apple.com/account/subscriptions';

/**
 * Asks the backend to pull the Viewer's Plus from RevenueCat (POST
 * /me/plus/refresh) and keeps the session's Viewer in step. Resolves with the
 * Viewer as it is now (`has_plus` says whether Plus unlocked).
 */
export function useRefreshPlus() {
  const { api, setViewer } = useSession();

  return useCallback(async (): Promise<Viewer> => {
    const { viewer } = await api.refreshPlus();
    setViewer(viewer);
    return viewer;
  }, [api, setViewer]);
}

export type RestoreState = 'idle' | 'restoring' | 'restored' | 'nothing' | 'failed';

/** What the Viewer is told once a restore has finished (flow 7). No store error codes. */
export const RESTORE_MESSAGES: Record<Exclude<RestoreState, 'idle' | 'restoring'>, string> = {
  restored: 'Plus is restored. Every episode is unlocked.',
  nothing: `No Headcanon Plus subscription was found for this ${Platform.OS === 'android' ? 'Google Play' : 'App Store'} account.`,
  failed: 'Couldn’t restore purchases. Check your connection and try again.',
};

/**
 * Restore purchases, on the paywall and in Settings: the store brings the
 * subscription back to this Viewer, then the backend refreshes their Plus.
 */
export function useRestorePurchases() {
  const purchases = usePurchases();
  const refreshPlus = useRefreshPlus();
  const [state, setState] = useState<RestoreState>('idle');

  const restore = useCallback(async () => {
    setState('restoring');
    try {
      const outcome = await purchases.restore();
      if (outcome.status === 'failed') {
        setState('failed');
      } else if (!outcome.hasPlus) {
        setState('nothing');
      } else {
        setState((await refreshPlus()).has_plus ? 'restored' : 'failed');
      }
    } catch {
      setState('failed');
    }
  }, [purchases, refreshPlus]);

  return { state, restore };
}

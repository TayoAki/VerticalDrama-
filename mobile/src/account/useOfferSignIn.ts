import { useRouter } from 'expo-router';
import { useCallback } from 'react';

import type { Viewer } from '@/api/types';
import { useAppleSignIn, useStorage } from '@/boundaries/AppProviders';

/**
 * Call right after a purchase has unlocked Plus, with the Viewer the refresh
 * answered (flow 16). The first time, on a phone with Sign in with Apple
 * (iOS only) and for a Viewer who isn't signed in yet, it opens the sign-in
 * sheet over the Episode, so Plus can follow the person to a new phone. "Not
 * now" closes it and the Episode plays on. It is never offered after a
 * purchase again.
 */
export function useOfferSignIn() {
  const appleSignIn = useAppleSignIn();
  const storage = useStorage();
  const router = useRouter();

  return useCallback(
    (viewer: Pick<Viewer, 'signed_in'>) => {
      async function offerOnce() {
        if (viewer.signed_in || !(await appleSignIn.isAvailable()) || (await storage.getItem('sign_in_offered'))) {
          return;
        }
        await storage.setItem('sign_in_offered', 'true');
        router.push('/sign-in');
      }

      // Signing in is a bonus: the purchase is done either way.
      offerOnce().catch(() => {});
    },
    [appleSignIn, storage, router],
  );
}

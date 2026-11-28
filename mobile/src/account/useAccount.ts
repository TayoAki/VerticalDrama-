import { useCallback } from 'react';

import { useAppleSignIn, usePurchases, usePush } from '@/boundaries/AppProviders';
import { registerDevice } from '@/push/register-device';
import { useSession } from '@/session/SessionProvider';

export type SignInResult = 'signed_in' | 'cancelled' | 'failed';

/**
 * The account in Settings (flows 16 and 19): Sign in with Apple, signing out
 * and deleting the account. Each one changes which Viewer this phone is, and
 * tells RevenueCat through the session (`setViewer` configures purchases).
 */
export function useAccount() {
  const appleSignIn = useAppleSignIn();
  const purchases = usePurchases();
  const push = usePush();
  const { api, viewer, setViewer, switchViewer, startOver } = useSession();

  /**
   * Starts this phone afresh as a new anonymous Viewer. With notifications on,
   * its device token goes to the new Viewer, which takes it from the old one,
   * so the phone stops getting the old account's pushes.
   */
  const startAfresh = useCallback(async () => {
    await startOver();
    if ((await push.getPermission()) === 'granted') {
      await registerDevice(push, api);
    }
  }, [startOver, push, api]);

  /**
   * Shows Apple's sheet, then links this phone's Viewer to the Apple ID. If
   * the Apple ID already has a Viewer, this phone merges into it and becomes
   * that Viewer. A purchase made on this phone still belongs to the old
   * Viewer's id in RevenueCat, so it's synced over, then Plus is refreshed.
   */
  const signIn = useCallback(async (): Promise<SignInResult> => {
    const outcome = await appleSignIn.signIn();
    if (outcome.status !== 'signed_in') {
      return outcome.status;
    }

    let signedIn;
    try {
      signedIn = await api.signInWithApple({
        identity_token: outcome.credential.identityToken,
        ...(outcome.credential.authorizationCode ? { authorization_code: outcome.credential.authorizationCode } : {}),
      });
    } catch {
      return 'failed';
    }
    await switchViewer(signedIn);

    if (signedIn.viewer.id !== viewer?.id) {
      try {
        await purchases.syncPurchases();
        setViewer((await api.refreshPlus()).viewer);
      } catch {
        // The merge kept the longer Plus already; Restore purchases moves the rest.
      }
    }
    return 'signed_in';
  }, [appleSignIn, api, switchViewer, viewer, purchases, setViewer]);

  /** Revokes this phone's token and starts it afresh as a new anonymous Viewer. */
  const signOut = useCallback(async () => {
    await api.signOut();
    await startAfresh();
  }, [api, startAfresh]);

  /** Deletes the account (and with it the device's push token), then starts the phone afresh. */
  const deleteAccount = useCallback(async () => {
    await api.deleteMe();
    // The account is gone even if this fails; the next call registers anyway.
    await startAfresh().catch(() => {});
  }, [api, startAfresh]);

  return { signIn, signOut, deleteAccount };
}

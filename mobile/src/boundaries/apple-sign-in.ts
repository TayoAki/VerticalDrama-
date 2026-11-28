import type { ComponentType } from 'react';

/**
 * Sign in with Apple (expo-apple-authentication): Apple's own sheet, which
 * hands back an identity token for `POST /auth/apple`. It exists on iOS only.
 * The real adapter is `expoAppleSignIn`; tests use `createFakeAppleSignIn`.
 */

/** What Apple's sheet hands back once the person has signed in. */
export type AppleCredential = {
  identityToken: string;
  authorizationCode: string | null;
};

export type AppleSignInOutcome =
  | { status: 'signed_in'; credential: AppleCredential }
  /** The person closed Apple's sheet. */
  | { status: 'cancelled' }
  | { status: 'failed' };

export type AppleSignIn = {
  /** Whether this device offers Sign in with Apple: iOS 13 or later, never Android. */
  isAvailable(): Promise<boolean>;
  /** Shows Apple's sheet. */
  signIn(): Promise<AppleSignInOutcome>;
  /** Apple's own "Sign in with Apple" button, which App Review expects to see. */
  Button: ComponentType<{ onPress: () => void }>;
};

/** For builds and platforms without Sign in with Apple. */
export const noAppleSignIn: AppleSignIn = {
  isAvailable: async () => false,
  signIn: async () => ({ status: 'failed' }),
  Button: () => null,
};

import { Pressable, Text } from 'react-native';

import type { AppleSignIn, AppleSignInOutcome } from '@/boundaries/apple-sign-in';

import { anAppleIdentityToken } from './fakes';

/**
 * Apple's Sign in with Apple sheet. `signIn()` signs in as the Apple identity
 * `sub`, with an identity token the fake API accepts; make it answer
 * otherwise with `appleSignIn.signIn.mockResolvedValueOnce({ status: 'cancelled' })`.
 * `available: false` is a device without it, such as an Android phone.
 */
export function createFakeAppleSignIn({ sub = 'apple-sub-1', available = true }: { sub?: string; available?: boolean } = {}) {
  return {
    isAvailable: jest.fn(async () => available),
    signIn: jest.fn(
      async (): Promise<AppleSignInOutcome> => ({
        status: 'signed_in',
        credential: { identityToken: anAppleIdentityToken(sub), authorizationCode: 'apple-authorization-code' },
      }),
    ),
    Button: ({ onPress }: { onPress: () => void }) => (
      <Pressable role="button" onPress={onPress}>
        <Text>Sign in with Apple</Text>
      </Pressable>
    ),
  } satisfies AppleSignIn;
}

export type FakeAppleSignIn = ReturnType<typeof createFakeAppleSignIn>;

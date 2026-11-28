import * as AppleAuthentication from 'expo-apple-authentication';
import { StyleSheet } from 'react-native';

import type { AppleSignIn } from './apple-sign-in';

/**
 * Sign in with Apple through expo-apple-authentication. The app asks for no
 * name and no email: the backend reads the email, if any, from the identity
 * token, and needs nothing else.
 */
export const expoAppleSignIn: AppleSignIn = {
  isAvailable: () => AppleAuthentication.isAvailableAsync().catch(() => false),

  async signIn() {
    try {
      const credential = await AppleAuthentication.signInAsync();
      if (!credential.identityToken) {
        return { status: 'failed' };
      }
      return {
        status: 'signed_in',
        credential: { identityToken: credential.identityToken, authorizationCode: credential.authorizationCode },
      };
    } catch (error) {
      const code = (error as { code?: unknown } | null)?.code;
      return code === 'ERR_REQUEST_CANCELED' ? { status: 'cancelled' } : { status: 'failed' };
    }
  },

  Button: ({ onPress }) => (
    <AppleAuthentication.AppleAuthenticationButton
      buttonType={AppleAuthentication.AppleAuthenticationButtonType.SIGN_IN}
      // White on Headcanon's black canvas, as Apple's guidelines suggest.
      buttonStyle={AppleAuthentication.AppleAuthenticationButtonStyle.WHITE}
      cornerRadius={999}
      style={styles.button}
      onPress={onPress}
    />
  ),
};

const styles = StyleSheet.create({
  button: {
    width: '100%',
    height: 50,
  },
});

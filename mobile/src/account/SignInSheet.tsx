import { useRouter } from 'expo-router';
import { useState } from 'react';
import { ActivityIndicator, Pressable, StyleSheet, Text, View } from 'react-native';

import { useAppleSignIn } from '@/boundaries/AppProviders';
import { colors } from '@/theme';

import { useAccount } from './useAccount';

/**
 * The sign-in sheet (flow 16): one reassuring line and Apple's own button.
 * Watching never needs an account, so it opens from Settings, and once after
 * a purchase (`useOfferSignIn`). Closing Apple's sheet just leaves this one
 * open.
 */
export function SignInSheet() {
  const router = useRouter();
  const { Button } = useAppleSignIn();
  const { signIn } = useAccount();
  const [state, setState] = useState<'idle' | 'signing_in' | 'failed'>('idle');

  const start = async () => {
    setState('signing_in');
    const result = await signIn();
    if (result === 'signed_in') {
      router.back();
    } else {
      setState(result === 'failed' ? 'failed' : 'idle');
    }
  };

  return (
    <View style={styles.sheet}>
      <Text role="heading" style={styles.title}>
        Keep Headcanon on every phone
      </Text>
      <Text style={styles.body}>
        Sign in to keep your Plus, My List and progress when you switch phones. You can keep watching without it.
      </Text>
      {state === 'signing_in' ? (
        <ActivityIndicator color={colors.accent} accessibilityLabel="Signing in" style={styles.button} />
      ) : (
        <View style={styles.button}>
          <Button onPress={start} />
        </View>
      )}
      {state === 'failed' ? (
        <Text role="alert" style={styles.error}>
          Sign in with Apple didn’t work. Try again.
        </Text>
      ) : null}
      <Pressable role="button" onPress={() => router.back()} style={({ pressed }) => [styles.notNow, pressed && styles.pressed]}>
        <Text style={styles.notNowLabel}>Not now</Text>
      </Pressable>
    </View>
  );
}

const styles = StyleSheet.create({
  sheet: {
    gap: 14,
    padding: 24,
    backgroundColor: colors.surface,
  },
  title: {
    color: colors.text,
    fontSize: 22,
    fontWeight: '800',
  },
  body: {
    color: colors.textMuted,
    fontSize: 16,
    lineHeight: 22,
  },
  button: {
    minHeight: 50,
    justifyContent: 'center',
    marginTop: 8,
  },
  error: {
    color: colors.text,
    fontSize: 15,
  },
  notNow: {
    alignItems: 'center',
    paddingVertical: 12,
  },
  pressed: {
    opacity: 0.6,
  },
  notNowLabel: {
    color: colors.textMuted,
    fontSize: 16,
    fontWeight: '600',
  },
});

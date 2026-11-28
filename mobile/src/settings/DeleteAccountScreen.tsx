import { useRouter } from 'expo-router';
import { useState } from 'react';
import { ActivityIndicator, Linking, Pressable, ScrollView, StyleSheet, Text, View } from 'react-native';

import { useAccount } from '@/account/useAccount';
import { usePurchases } from '@/boundaries/AppProviders';
import { STORE_NAME, STORE_SUBSCRIPTIONS_URL } from '@/plus/usePlus';
import { colors } from '@/theme';

/**
 * Delete account (flow 19, App Store rule 5.1.1(v)): first the warning that
 * deleting doesn't cancel a store subscription, with the store's page to
 * cancel it, then the confirmation, and an end state that says it's done.
 * The phone carries on as a new anonymous Viewer.
 */
export function DeleteAccountScreen() {
  const router = useRouter();
  const purchases = usePurchases();
  const { deleteAccount } = useAccount();
  const [state, setState] = useState<'idle' | 'deleting' | 'failed' | 'deleted'>('idle');

  const manage = async () => {
    const url = await purchases.getManagementUrl().catch(() => null);
    await Linking.openURL(url ?? STORE_SUBSCRIPTIONS_URL);
  };

  const confirm = async () => {
    setState('deleting');
    try {
      await deleteAccount();
      setState('deleted');
    } catch {
      setState('failed');
    }
  };

  if (state === 'deleted') {
    return (
      <View style={[styles.screen, styles.done]}>
        <Text role="heading" style={styles.title}>
          Your account is deleted.
        </Text>
        <Text style={styles.body}>
          Your progress, My List and likes are gone. You can keep watching on this phone without an account.
        </Text>
        <Pressable role="button" onPress={() => router.back()} style={({ pressed }) => [styles.primary, pressed && styles.pressed]}>
          <Text style={styles.primaryLabel}>Done</Text>
        </Pressable>
      </View>
    );
  }

  const deleting = state === 'deleting';

  return (
    <ScrollView contentContainerStyle={styles.screen}>
      <Text role="heading" style={styles.title}>
        Delete your account?
      </Text>
      <View style={styles.warning}>
        <Text style={styles.warningText}>
          {`Deleting your account doesn’t cancel Headcanon Plus. If you subscribed, cancel it in ${STORE_NAME} first, or you’ll keep being charged.`}
        </Text>
        <Pressable role="button" onPress={manage} style={({ pressed }) => [styles.secondary, pressed && styles.pressed]}>
          <Text style={styles.secondaryLabel}>Manage subscription</Text>
        </Pressable>
      </View>
      <Text style={styles.body}>
        We delete your sign-in, progress, My List, likes and Continue watching. Your fan votes stay in each vote’s
        results, without anything that identifies you. This can’t be undone.
      </Text>
      {state === 'failed' ? (
        <Text role="alert" style={styles.error}>
          Couldn’t delete your account. Check your connection and try again.
        </Text>
      ) : null}
      <Pressable
        role="button"
        aria-busy={deleting}
        disabled={deleting}
        onPress={confirm}
        style={({ pressed }) => [styles.destructive, pressed && styles.pressed]}
      >
        {deleting ? <ActivityIndicator color={colors.text} /> : <Text style={styles.destructiveLabel}>Delete my account</Text>}
      </Pressable>
      <Pressable role="button" disabled={deleting} onPress={() => router.back()} style={styles.cancel}>
        <Text style={styles.cancelLabel}>Cancel</Text>
      </Pressable>
    </ScrollView>
  );
}

const DESTRUCTIVE = '#DC2626';

const styles = StyleSheet.create({
  screen: {
    flexGrow: 1,
    gap: 16,
    padding: 20,
    backgroundColor: colors.background,
  },
  done: {
    justifyContent: 'center',
  },
  title: {
    color: colors.text,
    fontSize: 24,
    fontWeight: '800',
  },
  warning: {
    gap: 12,
    padding: 16,
    borderRadius: 16,
    borderWidth: 1,
    borderColor: colors.accent,
    backgroundColor: colors.surface,
  },
  warningText: {
    color: colors.text,
    fontSize: 16,
    lineHeight: 22,
  },
  body: {
    color: colors.textMuted,
    fontSize: 15,
    lineHeight: 21,
  },
  error: {
    color: colors.text,
    fontSize: 15,
  },
  pressed: {
    opacity: 0.6,
  },
  secondary: {
    alignItems: 'center',
    paddingVertical: 12,
    borderRadius: 999,
    borderWidth: 1,
    borderColor: colors.accent,
  },
  secondaryLabel: {
    color: colors.accent,
    fontSize: 15,
    fontWeight: '700',
  },
  destructive: {
    alignItems: 'center',
    marginTop: 8,
    paddingVertical: 15,
    borderRadius: 999,
    backgroundColor: DESTRUCTIVE,
  },
  destructiveLabel: {
    color: colors.text,
    fontSize: 16,
    fontWeight: '700',
  },
  cancel: {
    alignItems: 'center',
    paddingVertical: 12,
  },
  cancelLabel: {
    color: colors.textMuted,
    fontSize: 16,
    fontWeight: '600',
  },
  primary: {
    alignItems: 'center',
    marginTop: 8,
    paddingVertical: 15,
    borderRadius: 999,
    backgroundColor: colors.accent,
  },
  primaryLabel: {
    color: colors.onAccent,
    fontSize: 16,
    fontWeight: '700',
  },
});

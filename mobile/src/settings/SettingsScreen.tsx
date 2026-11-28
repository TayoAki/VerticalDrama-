import { useRouter } from 'expo-router';
import { useCallback, useState, type ReactNode } from 'react';
import { Linking, Pressable, ScrollView, StyleSheet, Text, View } from 'react-native';

import { useAccount } from '@/account/useAccount';
import { useAppleSignIn } from '@/boundaries/AppProviders';
import { useLoad } from '@/components/useLoad';
import { PRIVACY_URL, SUPPORT_URL, TERMS_URL } from '@/legal';
import { useSession } from '@/session/SessionProvider';
import { colors } from '@/theme';

import { DefaultCutRow } from './DefaultCutRow';
import { RestoreRow } from './RestoreRow';
import { Row, settingsStyles } from './Row';

/**
 * Settings (flow 18): the subscription and Restore, how the Viewer watches
 * (default Cut, notifications), the account (Sign in with Apple, sign out,
 * delete) and the fan-fiction notice, help, Terms and Privacy.
 */
export function SettingsScreen() {
  const router = useRouter();
  const { viewer } = useSession();
  const plan = viewer?.has_plus ? 'Headcanon Plus' : 'Not subscribed';

  return (
    <ScrollView contentContainerStyle={styles.screen}>
      <Section title="Subscription">
        <Row label="Subscription" value={plan} onPress={() => router.push('/settings/subscription')} />
        <RestoreRow />
      </Section>

      <Section title="Watching">
        <DefaultCutRow />
        <Row
          label="Notifications"
          hint="Turn them on or off in your phone’s settings."
          external
          onPress={() => Linking.openSettings()}
        />
      </Section>

      <AccountSection />

      <Section title="About">
        <Row label="Fan-fiction notice" onPress={() => router.push('/settings/notice')} />
        <Row label="Help" external onPress={() => Linking.openURL(SUPPORT_URL)} />
        <Row label="Terms of Use" external onPress={() => Linking.openURL(TERMS_URL)} />
        <Row label="Privacy Policy" external onPress={() => Linking.openURL(PRIVACY_URL)} />
      </Section>
    </ScrollView>
  );
}

function Section({ title, children }: { title: string; children: ReactNode }) {
  return (
    <View style={styles.section} accessibilityLabel={title}>
      <Text role="heading" style={styles.sectionTitle}>
        {title}
      </Text>
      {children}
    </View>
  );
}

/**
 * Signed out: Sign in with Apple, where the device offers it (iPhone only).
 * Signed in: sign out (after asking) and a low-key Delete account (flow 19).
 */
function AccountSection() {
  const router = useRouter();
  const { viewer } = useSession();
  const appleSignIn = useAppleSignIn();
  const available = useLoad(useCallback(() => appleSignIn.isAvailable(), [appleSignIn]));
  const offersSignIn = available.state === 'ready' && available.data;

  if (!viewer?.signed_in) {
    return offersSignIn ? (
      <Section title="Account">
        <Row
          label="Sign in"
          hint="Keep your Plus, My List and progress on a new phone."
          onPress={() => router.push('/sign-in')}
        />
      </Section>
    ) : null;
  }

  return (
    <Section title="Account">
      <SignOutRow />
      <Pressable
        role="button"
        onPress={() => router.push('/settings/delete')}
        style={({ pressed }) => [styles.delete, pressed && settingsStyles.pressed]}
      >
        <Text style={styles.deleteLabel}>Delete account</Text>
      </Pressable>
    </Section>
  );
}

function SignOutRow() {
  const { signOut } = useAccount();
  const [state, setState] = useState<'idle' | 'asking' | 'signing_out' | 'failed'>('idle');

  const confirm = async () => {
    setState('signing_out');
    try {
      await signOut();
    } catch {
      setState('failed');
    }
  };

  if (state === 'idle') {
    return (
      <>
        <Text style={styles.signedIn}>Signed in with Apple</Text>
        <Row label="Sign out" onPress={() => setState('asking')} />
      </>
    );
  }

  return (
    <View style={[settingsStyles.row, styles.confirm]}>
      <Text style={styles.confirmText}>
        Sign out on this phone? Your Plus, My List and progress stay with your Apple ID, and come back when you sign in
        again.
      </Text>
      {state === 'failed' ? (
        <Text role="alert" style={styles.confirmText}>
          Couldn’t sign out. Check your connection and try again.
        </Text>
      ) : null}
      <View style={styles.confirmButtons}>
        <Pressable
          role="button"
          disabled={state === 'signing_out'}
          onPress={() => setState('idle')}
          style={({ pressed }) => [styles.confirmButton, pressed && settingsStyles.pressed]}
        >
          <Text style={styles.stayLabel}>Stay signed in</Text>
        </Pressable>
        <Pressable
          role="button"
          aria-busy={state === 'signing_out'}
          disabled={state === 'signing_out'}
          onPress={confirm}
          style={({ pressed }) => [styles.confirmButton, styles.signOut, pressed && settingsStyles.pressed]}
        >
          <Text style={styles.signOutLabel}>Sign out of Headcanon</Text>
        </Pressable>
      </View>
    </View>
  );
}

const styles = StyleSheet.create({
  screen: {
    gap: 28,
    padding: 16,
    paddingBottom: 40,
    backgroundColor: colors.background,
  },
  section: {
    gap: 10,
  },
  sectionTitle: {
    paddingHorizontal: 4,
    color: colors.textMuted,
    fontSize: 13,
    fontWeight: '700',
    textTransform: 'uppercase',
    letterSpacing: 0.5,
  },
  signedIn: {
    paddingHorizontal: 4,
    color: colors.textMuted,
    fontSize: 15,
  },
  delete: {
    alignSelf: 'flex-start',
    paddingVertical: 10,
    paddingHorizontal: 4,
  },
  deleteLabel: {
    color: '#F87171',
    fontSize: 15,
    fontWeight: '600',
  },
  confirm: {
    flexDirection: 'column',
    alignItems: 'stretch',
    gap: 12,
  },
  confirmText: {
    color: colors.text,
    fontSize: 15,
    lineHeight: 21,
  },
  confirmButtons: {
    flexDirection: 'row',
    gap: 10,
  },
  confirmButton: {
    flex: 1,
    alignItems: 'center',
    paddingVertical: 12,
    borderRadius: 999,
    borderWidth: 1,
    borderColor: colors.border,
  },
  signOut: {
    borderColor: colors.accent,
  },
  stayLabel: {
    color: colors.text,
    fontSize: 15,
    fontWeight: '600',
  },
  signOutLabel: {
    color: colors.accent,
    fontSize: 15,
    fontWeight: '700',
  },
});

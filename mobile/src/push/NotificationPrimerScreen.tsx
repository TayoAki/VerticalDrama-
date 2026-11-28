import Ionicons from '@expo/vector-icons/Ionicons';
import { useLocalSearchParams, useRouter } from 'expo-router';
import { useState } from 'react';
import { Pressable, StyleSheet, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';

import { usePush } from '@/boundaries/AppProviders';
import { useViewerApi } from '@/session/SessionProvider';
import { colors } from '@/theme';

import { registerDevice } from './register-device';

/**
 * The notification primer (flow 17), a sheet opened by
 * `useOfferNotifications` after the Viewer's first Reminder or Ballot. It
 * shows the push they'd get and asks before the system prompt, which only
 * "Turn on notifications" shows. "Not now" closes it and leaves the prompt
 * unused for later.
 */
export function NotificationPrimerScreen() {
  const { reason, series } = useLocalSearchParams<{ reason?: 'reminder' | 'ballot'; series?: string }>();
  const push = usePush();
  const api = useViewerApi();
  const router = useRouter();
  const [asking, setAsking] = useState(false);
  const copy = reason === 'reminder' && series ? reminderCopy(series) : BALLOT_COPY;

  const turnOn = () => {
    setAsking(true);
    push
      .requestPermission()
      .then((permission) => {
        if (permission === 'granted') {
          registerDevice(push, api).catch(() => {});
        }
      })
      .catch(() => {})
      .finally(() => router.back());
  };

  return (
    <SafeAreaView edges={['bottom']} style={styles.sheet}>
      <View style={styles.preview} accessible accessibilityLabel={`For example: ${copy.title}. ${copy.body}`}>
        <View style={styles.previewIcon}>
          <Text style={styles.previewIconLetter}>H</Text>
        </View>
        <View style={styles.previewText}>
          <View style={styles.previewHeader}>
            <Text style={styles.previewApp}>HEADCANON</Text>
            <Text style={styles.previewTime}>now</Text>
          </View>
          <Text style={styles.previewTitle}>{copy.title}</Text>
          <Text style={styles.previewBody} numberOfLines={2}>
            {copy.body}
          </Text>
        </View>
      </View>

      <Text role="heading" style={styles.heading}>
        {copy.heading}
      </Text>
      <Text style={styles.explanation}>{copy.explanation}</Text>

      <View style={styles.actions}>
        <Pressable
          role="button"
          accessibilityLabel="Turn on notifications"
          disabled={asking}
          onPress={turnOn}
          style={({ pressed }) => [styles.primary, pressed && styles.pressed]}
        >
          <Ionicons name="notifications" size={18} color={colors.onAccent} />
          <Text style={styles.primaryLabel}>Turn on notifications</Text>
        </Pressable>
        <Pressable role="button" disabled={asking} onPress={() => router.back()} hitSlop={8}>
          <Text style={styles.secondaryLabel}>Not now</Text>
        </Pressable>
      </View>
    </SafeAreaView>
  );
}

type PrimerCopy = { heading: string; explanation: string; title: string; body: string };

/** The push a Reminder brings, as the backend writes it (`PushNotification::seriesIsLive`). */
function reminderCopy(series: string): PrimerCopy {
  return {
    heading: 'Get told when it’s Live',
    explanation: `Turn on notifications and we’ll tell you the moment ${series} drops. We only notify you about stories you asked for.`,
    title: `${series} is Live`,
    body: 'Episode 1 is ready. Tap to start watching.',
  };
}

/** The push a Ballot brings (`PushNotification::endingDropped`). */
const BALLOT_COPY: PrimerCopy = {
  heading: 'Get told when your ending drops',
  explanation:
    'Turn on notifications and we’ll tell you when the episode your vote decides is out. We only notify you about stories you asked for.',
  title: 'Your ending dropped',
  body: 'The next episode is out. See if your pick won.',
};

const styles = StyleSheet.create({
  sheet: {
    flex: 1,
    gap: 16,
    paddingHorizontal: 20,
    paddingTop: 28,
    backgroundColor: colors.surface,
  },
  preview: {
    flexDirection: 'row',
    gap: 12,
    padding: 14,
    borderRadius: 18,
    backgroundColor: 'rgba(255, 255, 255, 0.08)',
  },
  previewIcon: {
    width: 38,
    height: 38,
    alignItems: 'center',
    justifyContent: 'center',
    borderRadius: 9,
    backgroundColor: colors.accent,
  },
  previewIconLetter: {
    color: colors.onAccent,
    fontSize: 20,
    fontWeight: '900',
  },
  previewText: {
    flex: 1,
    gap: 2,
  },
  previewHeader: {
    flexDirection: 'row',
    justifyContent: 'space-between',
  },
  previewApp: {
    color: colors.textMuted,
    fontSize: 12,
    fontWeight: '600',
    letterSpacing: 0.5,
  },
  previewTime: {
    color: colors.textMuted,
    fontSize: 12,
  },
  previewTitle: {
    color: colors.text,
    fontSize: 15,
    fontWeight: '700',
  },
  previewBody: {
    color: colors.text,
    fontSize: 14,
  },
  heading: {
    marginTop: 8,
    color: colors.text,
    fontSize: 22,
    fontWeight: '800',
    textAlign: 'center',
  },
  explanation: {
    color: colors.textMuted,
    fontSize: 15,
    lineHeight: 21,
    textAlign: 'center',
  },
  actions: {
    alignItems: 'center',
    gap: 18,
    marginTop: 8,
  },
  primary: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    alignSelf: 'stretch',
    gap: 8,
    paddingVertical: 15,
    borderRadius: 999,
    backgroundColor: colors.accent,
  },
  pressed: {
    opacity: 0.7,
  },
  primaryLabel: {
    color: colors.onAccent,
    fontSize: 16,
    fontWeight: '700',
  },
  secondaryLabel: {
    color: colors.textMuted,
    fontSize: 16,
    fontWeight: '600',
  },
});

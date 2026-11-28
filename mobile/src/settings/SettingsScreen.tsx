import Ionicons from '@expo/vector-icons/Ionicons';
import { useRouter } from 'expo-router';
import { Pressable, ScrollView, StyleSheet, Text, View } from 'react-native';

import { useSession } from '@/session/SessionProvider';
import { colors } from '@/theme';

import { RestoreRow } from './RestoreRow';

/**
 * Settings (flow 18). For now it holds the subscription and Restore
 * purchases; ticket 10 adds notifications, the default Cut, help, Terms,
 * Privacy, the fan-fiction notice and the account.
 */
export function SettingsScreen() {
  const router = useRouter();
  const { viewer } = useSession();
  const plan = viewer?.has_plus ? 'Headcanon Plus' : 'Not subscribed';

  return (
    <ScrollView contentContainerStyle={styles.screen}>
      <View style={styles.section}>
        <Pressable
          role="button"
          accessibilityLabel={`Subscription, ${plan}`}
          onPress={() => router.push('/settings/subscription')}
          style={({ pressed }) => [styles.row, pressed && styles.pressed]}
        >
          <Text style={styles.label}>Subscription</Text>
          <View style={styles.value}>
            <Text style={styles.valueText}>{plan}</Text>
            <Ionicons name="chevron-forward" size={18} color={colors.textMuted} />
          </View>
        </Pressable>
        <RestoreRow />
      </View>
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  screen: {
    padding: 16,
    backgroundColor: colors.background,
  },
  section: {
    gap: 12,
  },
  row: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingVertical: 14,
    paddingHorizontal: 16,
    borderRadius: 12,
    backgroundColor: colors.surface,
  },
  pressed: {
    opacity: 0.6,
  },
  label: {
    color: colors.text,
    fontSize: 16,
    fontWeight: '600',
  },
  value: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
  },
  valueText: {
    color: colors.textMuted,
    fontSize: 15,
  },
});

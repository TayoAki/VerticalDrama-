import { ActivityIndicator, Pressable, StyleSheet, Text, View } from 'react-native';

import { RESTORE_MESSAGES, useRestorePurchases } from '@/plus/usePlus';
import { colors } from '@/theme';

/**
 * Restore purchases (flow 7), with a message once it has finished: for a
 * Viewer whose Plus was bought on another phone or before a reinstall.
 */
export function RestoreRow() {
  const { state, restore } = useRestorePurchases();
  const restoring = state === 'restoring';

  return (
    <View style={styles.wrap}>
      <Pressable
        role="button"
        accessibilityLabel="Restore purchases"
        aria-busy={restoring}
        disabled={restoring}
        onPress={restore}
        style={({ pressed }) => [styles.row, pressed && styles.pressed]}
      >
        <Text style={styles.label}>Restore purchases</Text>
        {restoring ? <ActivityIndicator color={colors.accent} /> : null}
      </Pressable>
      <Text style={styles.hint}>Bought Plus on another phone, or reinstalled the app? Restore brings it back.</Text>
      {state !== 'idle' && state !== 'restoring' ? (
        <Text role="alert" style={styles.message}>
          {RESTORE_MESSAGES[state]}
        </Text>
      ) : null}
    </View>
  );
}

const styles = StyleSheet.create({
  wrap: {
    gap: 6,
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
  hint: {
    paddingHorizontal: 4,
    color: colors.textMuted,
    fontSize: 13,
  },
  message: {
    paddingHorizontal: 4,
    color: colors.text,
    fontSize: 15,
  },
});

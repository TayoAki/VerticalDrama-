import Ionicons from '@expo/vector-icons/Ionicons';
import { Pressable, StyleSheet, Text, View } from 'react-native';

import { colors } from '@/theme';

/**
 * One Settings row: a button named by its label (and its value, if it shows
 * one), with a chevron, or an arrow when it leaves the app.
 */
export function Row({
  label,
  value,
  hint,
  external = false,
  onPress,
}: {
  label: string;
  /** Shown on the right, and read after the label, e.g. "Subscription, Headcanon Plus". */
  value?: string;
  /** A line under the label, read as the button's hint. */
  hint?: string;
  /** Opens a web page or the phone's settings. */
  external?: boolean;
  onPress: () => void;
}) {
  return (
    <Pressable
      role="button"
      accessibilityLabel={value ? `${label}, ${value}` : label}
      accessibilityHint={hint}
      onPress={onPress}
      style={({ pressed }) => [settingsStyles.row, pressed && settingsStyles.pressed]}
    >
      <View style={styles.text}>
        <Text style={settingsStyles.label}>{label}</Text>
        {hint ? <Text style={styles.hint}>{hint}</Text> : null}
      </View>
      <View style={styles.value}>
        {value ? <Text style={styles.valueText}>{value}</Text> : null}
        <Ionicons name={external ? 'open-outline' : 'chevron-forward'} size={18} color={colors.textMuted} />
      </View>
    </Pressable>
  );
}

export const settingsStyles = StyleSheet.create({
  row: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    gap: 12,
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
});

const styles = StyleSheet.create({
  text: {
    flex: 1,
    gap: 2,
  },
  hint: {
    color: colors.textMuted,
    fontSize: 13,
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

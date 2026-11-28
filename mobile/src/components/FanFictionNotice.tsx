import { StyleSheet, Text, View } from 'react-native';

import { colors } from '@/theme';

/** The notice every Series page (and the web landing page) carries. */
export const FAN_FICTION_NOTICE =
  'Unofficial fan work. Not affiliated with or endorsed by the rights holders. Made with AI. All characters are 18+.';

export function FanFictionNotice() {
  return (
    <View style={styles.notice}>
      <Text style={styles.label}>Fan fiction</Text>
      <Text style={styles.text}>{FAN_FICTION_NOTICE}</Text>
    </View>
  );
}

const styles = StyleSheet.create({
  notice: {
    gap: 4,
    padding: 12,
    borderRadius: 12,
    borderWidth: StyleSheet.hairlineWidth,
    borderColor: colors.border,
    backgroundColor: colors.surface,
  },
  label: {
    color: colors.accent,
    fontSize: 12,
    fontWeight: '700',
    textTransform: 'uppercase',
    letterSpacing: 0.5,
  },
  text: {
    color: colors.textMuted,
    fontSize: 13,
    lineHeight: 18,
  },
});

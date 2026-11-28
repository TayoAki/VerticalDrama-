import { useEffect } from 'react';
import { Pressable, StyleSheet, Text, View, type StyleProp, type ViewStyle } from 'react-native';

import { colors } from '@/theme';

/** How long a toast stays up. */
const TOAST_MILLISECONDS = 4000;

/**
 * A short confirmation over the screen, like "Saved to My List · View", with
 * an optional action. It calls `onHide` after a few seconds; render it with a
 * new `key` to show it afresh.
 */
export function Toast({
  message,
  action,
  onHide,
  style,
}: {
  message: string;
  action?: { label: string; onPress: () => void };
  onHide: () => void;
  style?: StyleProp<ViewStyle>;
}) {
  useEffect(() => {
    const timer = setTimeout(onHide, TOAST_MILLISECONDS);
    return () => clearTimeout(timer);
  }, [onHide]);

  return (
    <View style={[styles.toast, style]} accessibilityLiveRegion="polite">
      <Text style={styles.message}>{message}</Text>
      {action ? (
        <>
          <Text style={styles.separator} accessible={false}>
            ·
          </Text>
          <Pressable role="button" onPress={action.onPress} hitSlop={12}>
            <Text style={styles.action}>{action.label}</Text>
          </Pressable>
        </>
      ) : null}
    </View>
  );
}

const styles = StyleSheet.create({
  toast: {
    flexDirection: 'row',
    alignItems: 'center',
    alignSelf: 'center',
    gap: 8,
    paddingHorizontal: 18,
    paddingVertical: 12,
    borderRadius: 999,
    backgroundColor: 'rgba(20, 20, 20, 0.95)',
  },
  message: {
    color: colors.text,
    fontSize: 15,
    fontWeight: '600',
  },
  separator: {
    color: colors.textMuted,
    fontSize: 15,
  },
  action: {
    color: colors.accent,
    fontSize: 15,
    fontWeight: '700',
  },
});

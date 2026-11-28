import { StyleSheet, Text } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';

import { colors } from '@/theme';

/** Stands in for a screen a later ticket builds. */
export function PlaceholderScreen({ title, body }: { title: string; body: string }) {
  return (
    <SafeAreaView style={styles.screen}>
      <Text role="heading" style={styles.title}>
        {title}
      </Text>
      <Text style={styles.body}>{body}</Text>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  screen: {
    flex: 1,
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
    padding: 24,
    backgroundColor: colors.background,
  },
  title: {
    color: colors.text,
    fontSize: 28,
    fontWeight: '700',
  },
  body: {
    color: colors.textMuted,
    fontSize: 16,
    textAlign: 'center',
  },
});

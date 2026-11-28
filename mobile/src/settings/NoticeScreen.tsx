import { ScrollView, StyleSheet, Text } from 'react-native';

import { FAN_FICTION_NOTICE } from '@/components/FanFictionNotice';
import { colors } from '@/theme';

/**
 * The fan-fiction notice (flow 18), with the spec's words: what every Series
 * on Headcanon is, and how to report one that breaks it.
 */
export function NoticeScreen() {
  return (
    <ScrollView contentContainerStyle={styles.screen}>
      <Text role="heading" style={styles.label}>
        Fan fiction
      </Text>
      <Text style={styles.notice}>{FAN_FICTION_NOTICE}</Text>
      <Text style={styles.body}>
        Every Series on Headcanon is a new story told with characters fans already love. See something that shouldn’t be
        here? Tap … on the episode, then Report episode.
      </Text>
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  screen: {
    gap: 16,
    padding: 20,
    backgroundColor: colors.background,
  },
  label: {
    color: colors.accent,
    fontSize: 13,
    fontWeight: '700',
    textTransform: 'uppercase',
    letterSpacing: 0.5,
  },
  notice: {
    color: colors.text,
    fontSize: 22,
    fontWeight: '700',
    lineHeight: 30,
  },
  body: {
    color: colors.textMuted,
    fontSize: 16,
    lineHeight: 23,
  },
});

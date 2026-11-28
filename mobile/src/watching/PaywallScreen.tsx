import { useRouter } from 'expo-router';
import { Pressable, StyleSheet, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';

import { colors } from '@/theme';

/**
 * Stands in for the paywall modal (`/paywall?series_id=&episode_number=`),
 * which ticket 05 builds. The feed opens it from a Locked episode.
 */
export function PaywallScreen() {
  const router = useRouter();

  return (
    <SafeAreaView style={styles.screen}>
      <View style={styles.body}>
        <Text role="heading" style={styles.title}>
          Headcanon Plus
        </Text>
        <Text style={styles.text}>Every episode of every Series, and you vote on what happens next.</Text>
      </View>
      <Pressable role="button" onPress={() => router.back()} style={styles.close}>
        <Text style={styles.closeLabel}>Close</Text>
      </Pressable>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  screen: {
    flex: 1,
    padding: 24,
    backgroundColor: colors.background,
  },
  body: {
    flex: 1,
    alignItems: 'center',
    justifyContent: 'center',
    gap: 12,
  },
  title: {
    color: colors.text,
    fontSize: 28,
    fontWeight: '800',
  },
  text: {
    color: colors.textMuted,
    fontSize: 16,
    textAlign: 'center',
  },
  close: {
    alignSelf: 'center',
    paddingHorizontal: 28,
    paddingVertical: 14,
  },
  closeLabel: {
    color: colors.accent,
    fontSize: 16,
    fontWeight: '700',
  },
});

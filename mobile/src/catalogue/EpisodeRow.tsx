import Ionicons from '@expo/vector-icons/Ionicons';
import { useRouter } from 'expo-router';
import { Pressable, StyleSheet, Text, View } from 'react-native';

import type { EpisodeAccess, EpisodeSummary } from '@/api/types';
import { colors } from '@/theme';

const LOOK: Record<EpisodeAccess, { icon: keyof typeof Ionicons.glyphMap; status: string }> = {
  granted: { icon: 'play-circle', status: 'Play' },
  locked: { icon: 'lock-closed', status: 'Locked' },
  unavailable: { icon: 'time-outline', status: 'Not available yet' },
};

/**
 * One Episode in a Series' list: a play icon when the Viewer can watch it,
 * a lock past the Paywall point, and a clock before it can play.
 */
export function EpisodeRow({ episode }: { episode: EpisodeSummary }) {
  const router = useRouter();
  const look = LOOK[episode.access];

  return (
    <Pressable
      role="button"
      accessibilityLabel={`EP ${episode.number} · ${episode.title} · ${look.status}`}
      // Locked Episodes open the paywall once it exists (tickets 04 and 05).
      disabled={episode.access !== 'granted'}
      onPress={() => router.navigate({ pathname: '/', params: { from_episode: String(episode.id) } })}
      style={({ pressed }) => [styles.row, pressed && styles.pressed]}
    >
      <Text style={styles.number}>{episode.number}</Text>
      <View style={styles.text}>
        <Text style={[styles.title, episode.access === 'unavailable' && styles.muted]} numberOfLines={1}>
          {episode.title}
        </Text>
        {episode.access === 'unavailable' ? <Text style={styles.note}>Not available yet</Text> : null}
      </View>
      <Ionicons
        name={look.icon}
        size={24}
        color={episode.access === 'granted' ? colors.accent : colors.textMuted}
        accessible={false}
      />
    </Pressable>
  );
}

const styles = StyleSheet.create({
  row: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 14,
    paddingVertical: 12,
    borderBottomWidth: StyleSheet.hairlineWidth,
    borderBottomColor: colors.border,
  },
  pressed: {
    opacity: 0.6,
  },
  number: {
    width: 28,
    color: colors.textMuted,
    fontSize: 16,
    fontWeight: '700',
    textAlign: 'right',
  },
  text: {
    flex: 1,
    gap: 2,
  },
  title: {
    color: colors.text,
    fontSize: 16,
    fontWeight: '600',
  },
  muted: {
    color: colors.textMuted,
  },
  note: {
    color: colors.textMuted,
    fontSize: 12,
  },
});

import Ionicons from '@expo/vector-icons/Ionicons';
import { useRouter } from 'expo-router';
import { Pressable, StyleSheet, Text, View } from 'react-native';

import type { EpisodeAccess, EpisodeSummary } from '@/api/types';
import { colors } from '@/theme';
import { feedAt } from '@/watching/feedAt';

const LOOK: Record<EpisodeAccess, { icon: keyof typeof Ionicons.glyphMap; status: string }> = {
  granted: { icon: 'play-circle', status: 'Play' },
  locked: { icon: 'lock-closed', status: 'Locked' },
  unavailable: { icon: 'time-outline', status: 'Not available yet' },
};

/**
 * One Episode in a Series' list: a play icon when the Viewer can watch it,
 * a lock past the Paywall point, and a clock before it can play. Tapping a
 * playable one plays it in For You, and tapping a Locked one opens the paywall.
 *
 * In the episodes sheet, `current` marks the Episode on screen in the feed:
 * it is highlighted, and tapping it just closes the sheet.
 */
export function EpisodeRow({
  episode,
  seriesId,
  current = false,
}: {
  episode: EpisodeSummary;
  seriesId: number;
  current?: boolean;
}) {
  const router = useRouter();
  const look = LOOK[episode.access];
  const status = current && episode.access === 'granted' ? 'Playing' : look.status;

  const open = () => {
    if (current) {
      router.back();
    } else if (episode.access === 'locked') {
      router.push({
        pathname: '/paywall',
        params: { series_id: String(seriesId), episode_number: String(episode.number) },
      });
    } else {
      // Back to the For You tab underneath, rather than a second one on top.
      router.dismissTo(feedAt(episode.id));
    }
  };

  return (
    <Pressable
      role="button"
      accessibilityLabel={`EP ${episode.number} · ${episode.title} · ${status}`}
      aria-selected={current}
      disabled={episode.access === 'unavailable' && !current}
      onPress={open}
      style={({ pressed }) => [styles.row, current && styles.current, pressed && styles.pressed]}
    >
      <Text style={[styles.number, current && styles.currentText]}>{episode.number}</Text>
      <View style={styles.text}>
        <Text style={[styles.title, episode.access === 'unavailable' && styles.muted]} numberOfLines={1}>
          {episode.title}
        </Text>
        {status === 'Playing' ? <Text style={[styles.note, styles.currentText]}>Playing</Text> : null}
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
  current: {
    marginHorizontal: -10,
    paddingHorizontal: 10,
    borderRadius: 10,
    borderBottomColor: 'transparent',
    backgroundColor: colors.surface,
  },
  currentText: {
    color: colors.accent,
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

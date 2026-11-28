import { useRouter } from 'expo-router';
import { Pressable, StyleSheet, Text, View } from 'react-native';

import type { SeriesCard } from '@/api/types';
import { colors } from '@/theme';

import { availability, episodeCount, formatDropDate } from './format';
import { Poster } from './Poster';
import { ReminderButton } from './ReminderButton';

const CARD_WIDTH = 132;

/**
 * One Series in a Discover row (or the My List grid): poster, title, World,
 * Trope and whether it's Live yet (story 33). A Coming soon one has "Remind me" under it, beside
 * the link rather than inside it, so screen readers reach both.
 */
export function SeriesCardTile({ series, width = CARD_WIDTH }: { series: SeriesCard; width?: number }) {
  const router = useRouter();
  const label = [
    series.title,
    series.world,
    series.trope_label,
    ...(series.status === 'live'
      ? ['Live', episodeCount(series.episode_count)]
      : ['Coming soon', ...(series.drops_at ? [`drops ${formatDropDate(series.drops_at)}`] : [])]),
  ].join(', ');

  return (
    <View style={[styles.card, { width }]}>
      <Pressable
        role="link"
        accessibilityLabel={label}
        onPress={() => router.push({ pathname: '/series/[slug]', params: { slug: series.slug } })}
        style={({ pressed }) => [styles.link, pressed && styles.pressed]}
      >
        <Poster title={series.title} url={series.poster_url} width={width} />
        <Text style={styles.title} numberOfLines={1}>
          {series.title}
        </Text>
        <Text style={styles.world} numberOfLines={1}>
          {series.world}
        </Text>
        <Text style={styles.trope} numberOfLines={1}>
          {series.trope_label}
        </Text>
        <Text style={[styles.availability, series.status === 'live' && styles.live]} numberOfLines={1}>
          {availability(series)}
        </Text>
      </Pressable>
      {series.status === 'coming_soon' ? <ReminderButton series={series} compact /> : null}
    </View>
  );
}

const styles = StyleSheet.create({
  card: {
    gap: 8,
  },
  link: {
    gap: 4,
  },
  pressed: {
    opacity: 0.7,
  },
  title: {
    marginTop: 4,
    color: colors.text,
    fontSize: 15,
    fontWeight: '700',
  },
  world: {
    color: colors.textMuted,
    fontSize: 13,
  },
  trope: {
    color: colors.textMuted,
    fontSize: 12,
  },
  availability: {
    color: colors.textMuted,
    fontSize: 12,
    fontWeight: '600',
  },
  live: {
    color: colors.accent,
  },
});

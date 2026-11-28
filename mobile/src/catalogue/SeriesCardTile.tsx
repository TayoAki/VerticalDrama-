import { useRouter } from 'expo-router';
import { Pressable, StyleSheet, Text } from 'react-native';

import type { SeriesCard } from '@/api/types';
import { colors } from '@/theme';

import { availability, episodeCount, formatDropDate } from './format';
import { Poster } from './Poster';

const CARD_WIDTH = 132;

/** One Series in a Discover row (or the My List grid): poster, title, World and whether it's Live yet. */
export function SeriesCardTile({ series, width = CARD_WIDTH }: { series: SeriesCard; width?: number }) {
  const router = useRouter();
  const label = [
    series.title,
    series.world,
    ...(series.status === 'live'
      ? ['Live', episodeCount(series.episode_count)]
      : ['Coming soon', ...(series.drops_at ? [`drops ${formatDropDate(series.drops_at)}`] : [])]),
  ].join(', ');

  return (
    <Pressable
      role="link"
      accessibilityLabel={label}
      onPress={() => router.push({ pathname: '/series/[slug]', params: { slug: series.slug } })}
      style={({ pressed }) => [styles.card, { width }, pressed && styles.pressed]}
    >
      <Poster title={series.title} url={series.poster_url} width={width} />
      <Text style={styles.title} numberOfLines={1}>
        {series.title}
      </Text>
      <Text style={styles.world} numberOfLines={1}>
        {series.world}
      </Text>
      <Text style={[styles.availability, series.status === 'live' && styles.live]} numberOfLines={1}>
        {availability(series)}
      </Text>
    </Pressable>
  );
}

const styles = StyleSheet.create({
  card: {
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
  availability: {
    color: colors.textMuted,
    fontSize: 12,
    fontWeight: '600',
  },
  live: {
    color: colors.accent,
  },
});

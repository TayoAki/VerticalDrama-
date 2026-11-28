import { Stack, useLocalSearchParams } from 'expo-router';
import { useCallback } from 'react';
import { ScrollView, StyleSheet, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';

import { ApiError } from '@/api/client';
import type { SeriesResponse } from '@/api/types';
import { FanFictionNotice } from '@/components/FanFictionNotice';
import { LoadFailed, Loading } from '@/components/LoadStates';
import { useLoad } from '@/components/useLoad';
import { useViewerApi } from '@/session/SessionProvider';
import { colors } from '@/theme';

import { EpisodeRow } from './EpisodeRow';
import { episodeCount, formatDropDate } from './format';
import { Poster } from './Poster';
import { ReminderButton } from './ReminderButton';

/**
 * A Series page (flow 4): poster, World, Trope, synopsis, the fan-fiction
 * notice and every Episode, marked playable, locked or not available yet.
 */
export function SeriesScreen() {
  const { slug } = useLocalSearchParams<{ slug: string }>();
  const api = useViewerApi();
  const series = useLoad(useCallback(() => api.getSeries(slug), [api, slug]));

  return (
    <SafeAreaView edges={['bottom']} style={styles.screen}>
      <Stack.Screen options={{ headerShown: true, title: '', headerTransparent: true, headerBackTitle: 'Back' }} />
      {series.state === 'loading' ? <Loading /> : null}
      {series.state === 'failed' ? (
        series.error instanceof ApiError && series.error.status === 404 ? (
          <LoadFailed title="This Series isn’t available." />
        ) : (
          <LoadFailed
            title="Can't load this Series"
            body="Check your connection and try again."
            onRetry={series.retry}
          />
        )
      ) : null}
      {series.state === 'ready' ? <SeriesPage page={series.data} /> : null}
    </SafeAreaView>
  );
}

function SeriesPage({ page: { series, episodes } }: { page: SeriesResponse }) {
  const status =
    series.status === 'live'
      ? `Live · ${episodeCount(series.episode_count)}`
      : series.drops_at
        ? `Coming soon · Drops ${formatDropDate(series.drops_at)}`
        : 'Coming soon';

  return (
    <ScrollView contentContainerStyle={styles.content}>
      <View style={styles.hero}>
        <Poster title={series.title} url={series.poster_url} width={180} />
        <Text role="heading" style={styles.title}>
          {series.title}
        </Text>
        <Text style={styles.meta}>
          {series.world} · {series.trope_label}
        </Text>
        <Text style={[styles.status, series.status === 'live' && styles.live]}>{status}</Text>
        {series.status === 'coming_soon' ? (
          <View style={styles.reminder}>
            <ReminderButton series={series} />
          </View>
        ) : null}
      </View>

      <Text style={styles.synopsis}>{series.synopsis}</Text>
      <FanFictionNotice />

      <Text role="heading" style={styles.sectionHeading}>
        Episodes
      </Text>
      {episodes.length === 0 ? (
        <Text style={styles.empty}>Episodes arrive on the Drop date.</Text>
      ) : (
        <View>
          {episodes.map((episode) => (
            <EpisodeRow key={episode.id} episode={episode} seriesId={series.id} />
          ))}
        </View>
      )}
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  screen: {
    flex: 1,
    backgroundColor: colors.background,
  },
  content: {
    paddingTop: 96,
    paddingHorizontal: 16,
    paddingBottom: 32,
    gap: 16,
  },
  hero: {
    alignItems: 'center',
    gap: 6,
  },
  title: {
    marginTop: 10,
    color: colors.text,
    fontSize: 26,
    fontWeight: '800',
    textAlign: 'center',
  },
  meta: {
    color: colors.textMuted,
    fontSize: 15,
  },
  status: {
    color: colors.textMuted,
    fontSize: 14,
    fontWeight: '600',
  },
  live: {
    color: colors.accent,
  },
  reminder: {
    alignSelf: 'stretch',
    marginTop: 10,
  },
  synopsis: {
    color: colors.text,
    fontSize: 16,
    lineHeight: 23,
  },
  sectionHeading: {
    marginTop: 8,
    color: colors.text,
    fontSize: 19,
    fontWeight: '700',
  },
  empty: {
    color: colors.textMuted,
    fontSize: 15,
  },
});

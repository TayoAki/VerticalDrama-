import { useLocalSearchParams } from 'expo-router';
import { useCallback, useRef, type ComponentRef } from 'react';
import { ScrollView, StyleSheet, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';

import type { SeriesResponse } from '@/api/types';
import { EpisodeRow } from '@/catalogue/EpisodeRow';
import { episodeCount } from '@/catalogue/format';
import { LoadFailed, Loading } from '@/components/LoadStates';
import { useLoad } from '@/components/useLoad';
import { useViewerApi } from '@/session/SessionProvider';
import { colors } from '@/theme';

/** How far above the current Episode the list starts, so the one before it shows too. */
const CURRENT_ROW_OFFSET = 56;

/**
 * The episodes sheet (flow 4), opened from the feed's "N eps" button as a
 * half-height sheet over the player: every dropped Episode of the Series, a
 * play icon on the ones the Viewer can watch, a lock on the rest, and the one
 * in the feed (`current`, an Episode id) highlighted.
 */
export function EpisodesSheet() {
  const { slug, current } = useLocalSearchParams<{ slug: string; current?: string }>();
  const api = useViewerApi();
  const page = useLoad(useCallback(() => api.getSeries(slug), [api, slug]));

  return (
    <SafeAreaView edges={['bottom']} style={styles.sheet}>
      {page.state === 'loading' ? <Loading /> : null}
      {page.state === 'failed' ? (
        <LoadFailed title="Can't load the episodes" body="Check your connection and try again." onRetry={page.retry} />
      ) : null}
      {page.state === 'ready' ? <EpisodeList page={page.data} currentId={current} /> : null}
    </SafeAreaView>
  );
}

function EpisodeList({ page: { series, episodes }, currentId }: { page: SeriesResponse; currentId?: string }) {
  const list = useRef<ComponentRef<typeof ScrollView>>(null);

  return (
    <>
      <View style={styles.header}>
        <Text role="heading" style={styles.title} numberOfLines={1}>
          {series.title}
        </Text>
        <Text style={styles.count}>{episodeCount(series.episode_count)}</Text>
      </View>
      <ScrollView ref={list} contentContainerStyle={styles.rows}>
        {episodes.map((episode) => {
          const current = String(episode.id) === currentId;
          return (
            <View
              key={episode.id}
              // Start with the current Episode in view, however far down the list it is.
              onLayout={
                current
                  ? (event) =>
                      list.current?.scrollTo({
                        y: Math.max(0, event.nativeEvent.layout.y - CURRENT_ROW_OFFSET),
                        animated: false,
                      })
                  : undefined
              }
            >
              <EpisodeRow episode={episode} seriesId={series.id} current={current} />
            </View>
          );
        })}
      </ScrollView>
    </>
  );
}

const styles = StyleSheet.create({
  sheet: {
    flex: 1,
    backgroundColor: colors.surface,
  },
  header: {
    flexDirection: 'row',
    alignItems: 'baseline',
    gap: 10,
    paddingTop: 24,
    paddingHorizontal: 20,
    paddingBottom: 8,
  },
  title: {
    flexShrink: 1,
    color: colors.text,
    fontSize: 19,
    fontWeight: '800',
  },
  count: {
    color: colors.textMuted,
    fontSize: 14,
    fontWeight: '600',
  },
  rows: {
    paddingHorizontal: 20,
    paddingBottom: 24,
  },
});

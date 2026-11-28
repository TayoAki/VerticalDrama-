import { useLocalSearchParams } from 'expo-router';
import { useCallback } from 'react';
import { StyleSheet, View } from 'react-native';

import { LoadFailed, Loading } from '@/components/LoadStates';
import { EngagementProvider } from '@/engagement/Engagement';
import { useLoad } from '@/components/useLoad';
import { useViewerApi } from '@/session/SessionProvider';
import { colors } from '@/theme';

import { FeedPager } from './FeedPager';

/**
 * The For You tab: the feed, opened at the Viewer's Resume point, or at
 * `from_episode` when another screen jumps to an Episode (with `feedAt`).
 */
export function ForYouScreen() {
  const { from_episode: fromEpisode, jump } = useLocalSearchParams<{ from_episode?: string; jump?: string }>();
  // Each jump loads the feed afresh, even one to the Episode it was last opened at.
  return <ForYouFeed key={`${fromEpisode ?? 'resume'}:${jump ?? ''}`} fromEpisode={fromEpisode} />;
}

function ForYouFeed({ fromEpisode }: { fromEpisode: string | undefined }) {
  const api = useViewerApi();
  const feed = useLoad(
    useCallback(() => api.getFeed(fromEpisode ? { from_episode: Number(fromEpisode) } : {}), [api, fromEpisode]),
  );

  return (
    <View style={styles.screen}>
      {feed.state === 'loading' ? <Loading /> : null}
      {feed.state === 'failed' ? (
        <LoadFailed title="Can't load For You" body="Check your connection and try again." onRetry={feed.retry} />
      ) : null}
      {feed.state === 'ready' && feed.data.items.length === 0 ? (
        <LoadFailed title="New stories are on their way." />
      ) : null}
      {feed.state === 'ready' && feed.data.items.length > 0 ? (
        <EngagementProvider>
          {/* A new feed (another `from_episode`) starts again from its first item. */}
          <FeedPager key={fromEpisode ?? 'resume'} items={feed.data.items} />
        </EngagementProvider>
      ) : null}
    </View>
  );
}

const styles = StyleSheet.create({
  screen: {
    flex: 1,
    backgroundColor: colors.background,
  },
});

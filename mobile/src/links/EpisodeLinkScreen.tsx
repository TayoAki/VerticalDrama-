import { useLocalSearchParams, useRouter } from 'expo-router';
import { useCallback, useEffect, useRef } from 'react';
import { StyleSheet, View } from 'react-native';

import { ApiError } from '@/api/client';
import { LoadFailed, Loading } from '@/components/LoadStates';
import { useLoad } from '@/components/useLoad';
import { useViewerApi } from '@/session/SessionProvider';
import { colors } from '@/theme';
import { feedAt } from '@/watching/feedAt';

/**
 * `/s/{slug}/e/{number}`, the path every Episode link opens (flow 15). The
 * feed takes an Episode id, so this looks the Episode up on its Series page
 * (GET /series/{slug}) and opens For You there. A link to an Episode the app
 * can't find (a typo, a Series taken off, one not dropped yet) opens For You
 * as usual.
 */
export function EpisodeLinkScreen() {
  const { slug, number } = useLocalSearchParams<{ slug: string; number: string }>();
  const api = useViewerApi();
  const router = useRouter();
  const opened = useRef(false);
  const series = useLoad(
    useCallback(
      () =>
        api.getSeries(slug).catch((error: unknown) => {
          if (error instanceof ApiError && error.status === 404) {
            return null;
          }
          throw error;
        }),
      [api, slug],
    ),
  );

  useEffect(() => {
    if (series.state !== 'ready' || opened.current) {
      return;
    }
    opened.current = true;
    const episode = series.data?.episodes.find((candidate) => candidate.number === Number(number));
    // Back to the For You tab when it's open underneath, rather than a second one on top.
    router.dismissTo(episode ? feedAt(episode.id) : '/');
  }, [series, number, router]);

  return (
    <View style={styles.screen}>
      {series.state === 'failed' ? (
        <LoadFailed title="Can’t open this episode" body="Check your connection and try again." onRetry={series.retry} />
      ) : (
        <Loading />
      )}
    </View>
  );
}

const styles = StyleSheet.create({
  screen: {
    flex: 1,
    backgroundColor: colors.background,
  },
});

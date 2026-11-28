import Ionicons from '@expo/vector-icons/Ionicons';
import { useFocusEffect, useRouter } from 'expo-router';
import { useCallback, useState } from 'react';
import { Pressable, ScrollView, StyleSheet, Text, View } from 'react-native';

import type { ContinueWatchingItem } from '@/api/types';
import { Poster } from '@/catalogue/Poster';
import { useViewerApi } from '@/session/SessionProvider';
import { colors } from '@/theme';

import { feedAt } from './feedAt';

const CARD_WIDTH = 112;

/**
 * The Continue watching row at the top of Discover (flow 12): each Series the
 * Viewer started and hasn't finished, at its Resume point. Tapping one plays
 * it in For You; the corner button removes it from the row. The row reloads
 * whenever Discover comes back on screen, so it keeps up with For You, and it
 * isn't shown while it's empty.
 */
export function ContinueWatchingRow() {
  const api = useViewerApi();
  const router = useRouter();
  const [items, setItems] = useState<ContinueWatchingItem[]>([]);
  // Series being removed: hidden at once, and back if the API refuses.
  const [removing, setRemoving] = useState<ReadonlySet<number>>(() => new Set());

  useFocusEffect(
    useCallback(() => {
      let cancelled = false;
      // On failure the row keeps what it had; it's a shortcut, not the screen's content.
      api.getContinueWatching().then(
        (answer) => {
          if (!cancelled) {
            setItems(answer.items);
          }
        },
        () => {},
      );
      return () => {
        cancelled = true;
      };
    }, [api]),
  );

  const remove = (seriesId: number) => {
    setRemoving((was) => new Set(was).add(seriesId));
    const settle = () =>
      setRemoving((was) => {
        const next = new Set(was);
        next.delete(seriesId);
        return next;
      });
    api.removeFromContinueWatching(seriesId).then(() => {
      setItems((was) => was.filter((item) => item.series.id !== seriesId));
      settle();
    }, settle);
  };

  const shown = items.filter((item) => !removing.has(item.series.id));
  if (shown.length === 0) {
    return null;
  }

  return (
    <View style={styles.section}>
      <Text role="heading" style={styles.heading}>
        Continue watching
      </Text>
      <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.row}>
        {shown.map(({ series, episode }) => (
          <View key={series.id} style={styles.card}>
            <Pressable
              role="button"
              accessibilityLabel={`Resume ${series.title}, EP ${episode.number} of ${series.episode_count}`}
              // The row lives in the Discover tab, so this switches to the For You tab
              // beside it. (`dismissTo` does nothing from a tab: a tab navigator has no
              // screens to pop. From a screen pushed over the tabs, use `dismissTo`.)
              onPress={() => router.navigate(feedAt(episode.id))}
              style={({ pressed }) => pressed && styles.pressed}
            >
              <Poster title={series.title} url={series.poster_url} width={CARD_WIDTH} />
              <Text style={styles.title} numberOfLines={1}>
                {series.title}
              </Text>
              <Text style={styles.resume} numberOfLines={1}>
                EP {episode.number} of {series.episode_count}
              </Text>
            </Pressable>
            <Pressable
              role="button"
              accessibilityLabel={`Remove ${series.title} from Continue watching`}
              onPress={() => remove(series.id)}
              hitSlop={8}
              style={styles.remove}
            >
              <Ionicons name="close" size={16} color={colors.text} />
            </Pressable>
          </View>
        ))}
      </ScrollView>
    </View>
  );
}

const styles = StyleSheet.create({
  section: {
    gap: 12,
  },
  heading: {
    paddingHorizontal: 16,
    color: colors.text,
    fontSize: 19,
    fontWeight: '700',
  },
  row: {
    paddingHorizontal: 16,
    gap: 12,
  },
  card: {
    width: CARD_WIDTH,
  },
  pressed: {
    opacity: 0.7,
  },
  title: {
    marginTop: 8,
    color: colors.text,
    fontSize: 14,
    fontWeight: '700',
  },
  resume: {
    marginTop: 2,
    color: colors.accent,
    fontSize: 12,
    fontWeight: '600',
  },
  remove: {
    position: 'absolute',
    top: 6,
    right: 6,
    width: 26,
    height: 26,
    alignItems: 'center',
    justifyContent: 'center',
    borderRadius: 13,
    backgroundColor: 'rgba(0, 0, 0, 0.65)',
  },
});

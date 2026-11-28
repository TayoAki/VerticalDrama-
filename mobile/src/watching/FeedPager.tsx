import Ionicons from '@expo/vector-icons/Ionicons';
import { useFocusEffect, useIsFocused, useNavigation, useRouter } from 'expo-router';
import { useCallback, useEffect, useRef, useState } from 'react';
import {
  Dimensions,
  FlatList,
  Pressable,
  StyleSheet,
  Text,
  View,
  type NativeScrollEvent,
  type NativeSyntheticEvent,
} from 'react-native';

import type { FeedItem } from '@/api/types';
import { useStorage } from '@/boundaries/AppProviders';
import { colors } from '@/theme';

import { FeedPage } from './FeedPage';
import { useEpisodePlayback } from './useEpisodePlayback';

/** Seconds between an Episode ending and the next one starting. */
const AUTO_ADVANCE_SECONDS = 3;

/**
 * The For You pager (flows 1 and 2): one Episode per full-screen page, swiped
 * vertically. Only the page on screen plays. When an Episode ends, the next
 * starts after a 3-second countdown the Viewer can cancel.
 *
 * Landing on a Locked episode opens the paywall instead of playing (flow 5).
 * Closing it without buying goes back to the last Episode the Viewer can
 * play, paused at its Cliffhanger. Buying reloads the feed at the Locked
 * episode (the paywall does that), which then plays.
 */
export function FeedPager({ items }: { items: FeedItem[] }) {
  const focused = useIsFocused();
  const router = useRouter();
  const navigation = useNavigation();
  const list = useRef<FlatList<FeedItem>>(null);
  const [pageHeight, setPageHeight] = useState(() => Dimensions.get('window').height);
  const [activeIndex, setActiveIndex] = useState(0);
  const [visit, setVisit] = useState(0);
  const [paused, setPaused] = useState(false);
  const [startAt, setStartAt] = useState<'resume' | 'cliffhanger'>('resume');
  const [countdown, setCountdown] = useState<number | null>(null);
  // The visit whose Locked episode opened the paywall, so it opens once per landing.
  const paywallVisit = useRef<number | null>(null);
  // While the vote card asks for a Ballot, the Episode and any countdown wait for it.
  const [voteHolds, setVoteHolds] = useState(false);
  const hint = useSwipeHint(items.length > 1);
  const dismissHint = hint.dismiss;
  const hasNext = activeIndex + 1 < items.length;

  const goTo = useCallback(
    (index: number, { atCliffhanger = false }: { atCliffhanger?: boolean } = {}) => {
      setActiveIndex(index);
      setVisit((count) => count + 1);
      // Back at a Cliffhanger the Viewer has seen, the Episode waits for them to press Play.
      setPaused(atCliffhanger);
      setStartAt(atCliffhanger ? 'cliffhanger' : 'resume');
      setCountdown(null);
      dismissHint();
    },
    [dismissHint],
  );

  const playback = useEpisodePlayback({
    item: items[activeIndex],
    next: items[activeIndex + 1],
    visit,
    startAt,
    playing: focused && !paused && !voteHolds,
    onEnd: () => {
      if (hasNext) {
        setCountdown(AUTO_ADVANCE_SECONDS);
      }
    },
  });

  // Count down, then move to the next Episode.
  useEffect(() => {
    if (countdown === null || voteHolds) {
      return;
    }
    const tick = setTimeout(() => {
      if (countdown > 1) {
        setCountdown(countdown - 1);
        return;
      }
      list.current?.scrollToIndex({ index: activeIndex + 1, animated: true });
      goTo(activeIndex + 1);
    }, 1000);
    return () => clearTimeout(tick);
  }, [countdown, voteHolds, activeIndex, goTo]);

  // Leaving For You cancels a countdown, so nothing advances off screen.
  useFocusEffect(useCallback(() => () => setCountdown(null), []));

  // Reaching a Locked episode opens the paywall (a 402 from playback counts too).
  const locked = playback.state === 'locked' ? items[activeIndex] : undefined;
  useEffect(() => {
    if (!focused || !locked || paywallVisit.current === visit) {
      return;
    }
    paywallVisit.current = visit;
    router.push({
      pathname: '/paywall',
      params: { series_id: String(locked.series.id), episode_number: String(locked.episode.number) },
    });
  }, [router, focused, locked, visit]);

  // Back from that paywall still locked: return to the last Episode before it
  // that plays, at its Cliffhanger, with no other offer (ADR 0004).
  const latest = useRef({ locked, visit, items, activeIndex });
  useEffect(() => {
    latest.current = { locked, visit, items, activeIndex };
  });
  useEffect(
    () =>
      navigation.addListener('focus', () => {
        const now = latest.current;
        if (!now.locked || paywallVisit.current !== now.visit) {
          return;
        }
        const previous = now.items.slice(0, now.activeIndex).findLastIndex((item) => item.episode.access === 'granted');
        if (previous !== -1) {
          list.current?.scrollToIndex({ index: previous, animated: false });
          goTo(previous, { atCliffhanger: true });
        }
      }),
    [navigation, goTo],
  );

  const onSettle = (event: NativeSyntheticEvent<NativeScrollEvent>) => {
    const { contentOffset, layoutMeasurement } = event.nativeEvent;
    const index = Math.round(contentOffset.y / (layoutMeasurement.height || pageHeight));
    const settled = Math.min(items.length - 1, Math.max(0, index));
    if (settled !== activeIndex) {
      goTo(settled);
    }
  };

  return (
    <View style={styles.pager} onLayout={(event) => setPageHeight(event.nativeEvent.layout.height)}>
      <FlatList
        ref={list}
        data={items}
        keyExtractor={(item) => String(item.episode.id)}
        renderItem={({ item, index }) => (
          <FeedPage
            item={item}
            height={pageHeight}
            playback={index === activeIndex ? playback : null}
            paused={paused}
            onTogglePause={() => setPaused((was) => !was)}
            onVoteHold={setVoteHolds}
          />
        )}
        extraData={[activeIndex, playback, paused, pageHeight]}
        getItemLayout={(_, index) => ({ length: pageHeight, offset: pageHeight * index, index })}
        pagingEnabled
        decelerationRate="fast"
        showsVerticalScrollIndicator={false}
        onMomentumScrollEnd={onSettle}
        initialNumToRender={2}
        maxToRenderPerBatch={2}
        windowSize={3}
        accessibilityLabel="For You feed"
      />

      {hint.visible ? (
        <View style={[StyleSheet.absoluteFill, styles.hint]} pointerEvents="none">
          <Ionicons name="chevron-up" size={44} color={colors.text} />
          <Text style={styles.hintText}>Swipe up for the next episode</Text>
        </View>
      ) : null}

      {countdown !== null && !voteHolds ? (
        <View style={styles.countdown}>
          <Text style={styles.countdownText}>Next episode in {countdown}</Text>
          <Pressable role="button" onPress={() => setCountdown(null)} hitSlop={12}>
            <Text style={styles.cancel}>Cancel</Text>
          </Pressable>
        </View>
      ) : null}
    </View>
  );
}

/**
 * The swipe-up hint, shown over the playing video on the first launch only
 * (flow 1). It is marked as seen as soon as it shows, and hides on the first swipe.
 */
function useSwipeHint(canSwipe: boolean) {
  const storage = useStorage();
  const [visible, setVisible] = useState(false);

  useEffect(() => {
    if (!canSwipe) {
      return;
    }
    let cancelled = false;
    storage.getItem('swipe_hint_seen').then((seen) => {
      if (cancelled || seen) {
        return;
      }
      setVisible(true);
      storage.setItem('swipe_hint_seen', 'true').catch(() => {});
    });
    return () => {
      cancelled = true;
    };
  }, [storage, canSwipe]);

  const dismiss = useCallback(() => setVisible(false), []);
  return { visible, dismiss };
}

const styles = StyleSheet.create({
  pager: {
    flex: 1,
    backgroundColor: colors.background,
  },
  hint: {
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
    backgroundColor: 'rgba(0, 0, 0, 0.45)',
  },
  hintText: {
    color: colors.text,
    fontSize: 18,
    fontWeight: '700',
  },
  countdown: {
    position: 'absolute',
    alignSelf: 'center',
    bottom: 140,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 16,
    paddingHorizontal: 18,
    paddingVertical: 10,
    borderRadius: 999,
    backgroundColor: 'rgba(20, 20, 20, 0.9)',
  },
  countdownText: {
    color: colors.text,
    fontSize: 15,
    fontWeight: '700',
  },
  cancel: {
    color: colors.accent,
    fontSize: 15,
    fontWeight: '700',
  },
});

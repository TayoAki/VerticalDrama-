import Ionicons from '@expo/vector-icons/Ionicons';
import { useRouter } from 'expo-router';
import { useCallback, useState } from 'react';
import { ActivityIndicator, Image, Pressable, StyleSheet, Text, View } from 'react-native';

import type { FeedItem } from '@/api/types';
import { usePlayer } from '@/boundaries/AppProviders';
import { LoadFailed } from '@/components/LoadStates';
import { Toast } from '@/components/Toast';
import { useLike, useSaved } from '@/engagement/Engagement';
import { shareEpisode } from '@/engagement/share';
import { colors } from '@/theme';

import { CutToggle } from './CutToggle';
import type { EpisodePlayback } from './useEpisodePlayback';
import { VoteCard } from './VoteCard';

/**
 * One full-screen page of the For You feed. The active page (the one with
 * `playback`) shows the video; the others show the poster until the Viewer
 * swipes to them, and are hidden from screen readers meanwhile.
 */
export function FeedPage({
  item,
  height,
  playback,
  paused,
  onTogglePause,
  onVoteHold,
}: {
  item: FeedItem;
  height: number;
  /** Null unless this is the active page. */
  playback: EpisodePlayback | null;
  paused: boolean;
  onTogglePause: () => void;
  /** Told whether the vote card is holding playback for a Ballot. */
  onVoteHold: (holding: boolean) => void;
}) {
  const { Surface } = usePlayer();
  const state = playback?.state ?? (item.episode.access === 'granted' ? 'idle' : item.episode.access);

  return (
    <View style={[styles.page, { height }]} aria-hidden={playback === null}>
      {item.poster_url ? (
        <Image
          source={{ uri: item.poster_url }}
          style={StyleSheet.absoluteFill}
          resizeMode="cover"
          blurRadius={state === 'locked' ? 24 : 0}
          accessible={false}
        />
      ) : null}

      {playback?.state === 'ready' ? (
        <>
          <Surface style={StyleSheet.absoluteFill} />
          <Pressable
            role="button"
            accessibilityLabel={paused ? 'Play' : 'Pause'}
            onPress={onTogglePause}
            style={[StyleSheet.absoluteFill, styles.centred]}
          >
            {paused ? <Ionicons name="play" size={72} color={colors.text} style={styles.shadow} /> : null}
          </Pressable>
          <CutToggle
            cut={playback.playback.cut}
            available={playback.playback.available_cuts}
            onSwitch={playback.switchCut}
          />
        </>
      ) : null}
      {state === 'loading' ? (
        <View style={[StyleSheet.absoluteFill, styles.centred]}>
          <ActivityIndicator color={colors.accent} accessibilityLabel="Loading" />
        </View>
      ) : null}
      {state === 'locked' ? <LockedEpisode item={item} /> : null}
      {state === 'unavailable' ? (
        <View style={[StyleSheet.absoluteFill, styles.centred, styles.scrim]}>
          <Text style={styles.notice}>This episode isn’t available right now.</Text>
        </View>
      ) : null}
      {playback?.state === 'failed' ? (
        <View style={[StyleSheet.absoluteFill, styles.scrim]}>
          <LoadFailed
            title="Can’t play this episode"
            body="Check your connection and try again."
            onRetry={playback.retry}
          />
        </View>
      ) : null}

      <EpisodeInfo item={item} />
      <ActionRail item={item} />
      {playback?.state === 'ready' && item.has_vote ? (
        <VoteCard
          episodeId={item.episode.id}
          cliffhangerAtSeconds={playback.playback.cliffhanger_at_seconds}
          onHold={onVoteHold}
        />
      ) : null}
    </View>
  );
}

/**
 * Bottom left: Series title, "EP n of N", World and Trope (flow 2), with
 * "You voted for this" on an Episode that resolves a Vote the Viewer's pick
 * won (flow 9).
 */
function EpisodeInfo({ item }: { item: FeedItem }) {
  return (
    <View style={styles.info} pointerEvents="none">
      {item.voted_for_this ? (
        <View style={styles.votedPill}>
          <Ionicons name="checkmark-circle" size={14} color={colors.background} />
          <Text style={styles.votedLabel}>You voted for this</Text>
        </View>
      ) : null}
      <Text style={styles.episodePill}>
        EP {item.episode.number} of {item.episode_count}
      </Text>
      <Text style={styles.seriesTitle} numberOfLines={1}>
        {item.series.title}
      </Text>
      <Text style={styles.meta} numberOfLines={1}>
        {item.series.world} fan fiction · {item.series.trope_label}
      </Text>
    </View>
  );
}

/**
 * The right rail: like (with its count), save to My List, the episodes sheet,
 * share, and More (…), whose sheet holds Report episode. Like and save show at once and roll back if the API refuses
 * them. Saving shows "Saved to My List · View" (flow 12).
 */
function ActionRail({ item }: { item: FeedItem }) {
  const router = useRouter();
  const like = useLike(item);
  const save = useSaved(item.series);
  // When the Viewer last saved, which keys the toast so each save shows it afresh.
  const [savedAt, setSavedAt] = useState<number | null>(null);
  const hideToast = useCallback(() => setSavedAt(null), []);

  return (
    <>
      {/* A save the API refused takes its toast with it. */}
      {savedAt !== null && save.saved ? (
        <View style={styles.toast} pointerEvents="box-none">
          <Toast
            key={savedAt}
            message="Saved to My List"
            action={{
              label: 'View',
              onPress: () => {
                hideToast();
                router.push('/my-list');
              },
            }}
            onHide={hideToast}
          />
        </View>
      ) : null}

      <View style={styles.rail}>
        <RailButton
          icon="heart"
          label={`Like, ${like.likeCount} ${like.likeCount === 1 ? 'like' : 'likes'}`}
          caption={String(like.likeCount)}
          selected={like.liked}
          // Nobody can see an unavailable Episode, so it can't be liked either.
          onPress={item.episode.access === 'unavailable' ? undefined : like.toggle}
        />
        <RailButton
          icon="bookmark"
          label="Save to My List"
          caption={save.saved ? 'Saved' : 'Save'}
          selected={save.saved}
          onPress={() => setSavedAt(save.toggle() ? Date.now() : null)}
        />
        <RailButton
          icon="albums"
          label={`${item.episode_count} episodes`}
          caption={`${item.episode_count} eps`}
          onPress={() =>
            router.push({
              pathname: '/episodes',
              params: { slug: item.series.slug, current: String(item.episode.id) },
            })
          }
        />
        <RailButton icon="arrow-redo" label="Share" caption="Share" onPress={() => shareEpisode(item)} />
        <RailButton
          icon="ellipsis-horizontal"
          label="More"
          caption="More"
          onPress={() =>
            router.push({
              pathname: '/more',
              params: {
                episode_id: String(item.episode.id),
                title: `${item.series.title} · EP ${item.episode.number} · ${item.episode.title}`,
              },
            })
          }
        />
      </View>
    </>
  );
}

function RailButton({
  icon,
  label,
  caption,
  selected,
  onPress,
}: {
  icon: keyof typeof Ionicons.glyphMap;
  label: string;
  caption: string;
  /** For a toggle (like, save): whether it's on. */
  selected?: boolean;
  /** Without it the button shows, disabled. */
  onPress?: () => void;
}) {
  return (
    <Pressable
      role="button"
      accessibilityLabel={label}
      aria-selected={selected}
      disabled={!onPress}
      onPress={onPress}
      style={styles.railButton}
    >
      <Ionicons name={icon} size={32} color={selected ? colors.accent : colors.text} style={styles.shadow} />
      <Text style={styles.railCaption}>{caption}</Text>
    </Pressable>
  );
}

/** A Locked episode: the blurred poster and a way to Plus (the paywall itself is ticket 05). */
function LockedEpisode({ item }: { item: FeedItem }) {
  const router = useRouter();

  return (
    <View style={[StyleSheet.absoluteFill, styles.centred, styles.scrim]}>
      <Ionicons name="lock-closed" size={40} color={colors.accent} />
      <Text style={styles.lockedTitle}>EP {item.episode.number} · The story continues</Text>
      <Text style={styles.notice}>Unlock the rest of {item.series.title} with Headcanon Plus.</Text>
      <Pressable
        role="button"
        onPress={() =>
          router.push({
            pathname: '/paywall',
            params: { series_id: String(item.series.id), episode_number: String(item.episode.number) },
          })
        }
        style={({ pressed }) => [styles.unlock, pressed && styles.pressed]}
      >
        <Text style={styles.unlockLabel}>Unlock</Text>
      </Pressable>
    </View>
  );
}

const textShadow = {
  textShadowColor: 'rgba(0, 0, 0, 0.6)',
  textShadowOffset: { width: 0, height: 1 },
  textShadowRadius: 4,
} as const;

const styles = StyleSheet.create({
  page: {
    overflow: 'hidden',
    backgroundColor: colors.background,
  },
  centred: {
    alignItems: 'center',
    justifyContent: 'center',
  },
  scrim: {
    gap: 12,
    padding: 32,
    backgroundColor: 'rgba(0, 0, 0, 0.55)',
  },
  shadow: textShadow,
  notice: {
    color: colors.text,
    fontSize: 16,
    textAlign: 'center',
    ...textShadow,
  },
  info: {
    position: 'absolute',
    left: 16,
    right: 96,
    bottom: 24,
    gap: 6,
  },
  votedPill: {
    alignSelf: 'flex-start',
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    paddingHorizontal: 10,
    paddingVertical: 4,
    borderRadius: 999,
    backgroundColor: colors.accent,
  },
  votedLabel: {
    color: colors.background,
    fontSize: 13,
    fontWeight: '700',
  },
  episodePill: {
    alignSelf: 'flex-start',
    overflow: 'hidden',
    paddingHorizontal: 10,
    paddingVertical: 4,
    borderRadius: 999,
    backgroundColor: 'rgba(0, 0, 0, 0.5)',
    color: colors.text,
    fontSize: 13,
    fontWeight: '700',
  },
  seriesTitle: {
    color: colors.text,
    fontSize: 20,
    fontWeight: '800',
    ...textShadow,
  },
  meta: {
    color: colors.text,
    fontSize: 14,
    ...textShadow,
  },
  rail: {
    position: 'absolute',
    right: 12,
    bottom: 24,
    gap: 20,
    alignItems: 'center',
  },
  toast: {
    position: 'absolute',
    left: 16,
    right: 16,
    // Above the title block, and above the pager's "Next episode in" pill.
    bottom: 196,
    alignItems: 'center',
  },
  railButton: {
    alignItems: 'center',
    gap: 2,
  },
  railCaption: {
    color: colors.text,
    fontSize: 12,
    fontWeight: '600',
    ...textShadow,
  },
  lockedTitle: {
    color: colors.text,
    fontSize: 22,
    fontWeight: '800',
    textAlign: 'center',
  },
  unlock: {
    marginTop: 8,
    paddingHorizontal: 40,
    paddingVertical: 14,
    borderRadius: 999,
    backgroundColor: colors.accent,
  },
  pressed: {
    opacity: 0.7,
  },
  unlockLabel: {
    color: colors.onAccent,
    fontSize: 17,
    fontWeight: '800',
  },
});

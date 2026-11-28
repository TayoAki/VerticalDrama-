import Ionicons from '@expo/vector-icons/Ionicons';
import { Pressable, StyleSheet, Text, View } from 'react-native';

import type { Vote, VoteOption } from '@/api/types';
import { formatWhenItDrops } from '@/catalogue/format';
import { colors } from '@/theme';

import { useCliffhangerVote } from './useCliffhangerVote';

const count = new Intl.NumberFormat('en-US');

/**
 * The "what happens next" card at an Episode's Cliffhanger (flow 9). While it
 * asks, it sits over the frozen frame with the two Options as big buttons, as
 * in Yubo's "Would you rather". Once the Viewer votes, the results fill in in
 * the same place, as in Commons' polls: each Option's share, a check on their
 * pick and how many fans voted, then when the next episode drops (flow 9). A
 * closed Vote shows its results and the winning Option straight away.
 *
 * Render it on the active page only, for a granted Episode whose playback is
 * loaded (see `useCliffhangerVote`).
 */
export function VoteCard({
  episodeId,
  cliffhangerAtSeconds,
  onHold,
}: {
  episodeId: number;
  cliffhangerAtSeconds: number;
  onHold: (holding: boolean) => void;
}) {
  const card = useCliffhangerVote({ episodeId, cliffhangerAtSeconds, onHold });
  if (card.phase === 'hidden') {
    return null;
  }
  const { vote } = card;
  const asking = card.phase === 'asking';

  return (
    // While it asks, the scrim also keeps taps off the paused video underneath.
    <View style={[StyleSheet.absoluteFill, styles.overlay, asking && styles.scrim]} pointerEvents={asking ? 'auto' : 'box-none'}>
      <View style={styles.card}>
        <View style={styles.header}>
          <Text style={styles.eyebrow}>{vote.status === 'closed' ? 'Voting closed' : 'Fan vote'}</Text>
          {card.phase === 'results' ? (
            <Pressable role="button" accessibilityLabel="Hide results" onPress={card.hide} hitSlop={12}>
              <Ionicons name="close" size={22} color={colors.textMuted} />
            </Pressable>
          ) : null}
        </View>
        <Text role="heading" style={styles.question}>
          {vote.question}
        </Text>

        {asking ? (
          <>
            {vote.options.map((option) => (
              <Pressable
                key={option.id}
                role="button"
                disabled={card.sending}
                onPress={() => card.cast(option.id)}
                style={({ pressed }) => [styles.option, (pressed || card.sending) && styles.dimmed]}
              >
                <Text style={styles.optionLabel}>{option.label}</Text>
              </Pressable>
            ))}
            {card.failed ? <Text style={styles.error}>Your vote didn’t go through. Try again.</Text> : null}
            <Pressable role="button" onPress={card.skip} hitSlop={12} style={styles.notNow}>
              <Text style={styles.notNowLabel}>Not now</Text>
            </Pressable>
          </>
        ) : (
          <Results vote={vote} />
        )}
      </View>
    </View>
  );
}

function Results({ vote }: { vote: Vote }) {
  const total = vote.total_ballots ?? 0;
  return (
    <>
      {vote.options.map((option) => (
        <Result
          key={option.id}
          option={option}
          mine={option.id === vote.my_option_id}
          winner={option.id === vote.winning_option_id}
        />
      ))}
      <Text style={styles.total}>
        {count.format(total)} {total === 1 ? 'fan' : 'fans'} voted
      </Text>
      {vote.next_episode_drops_at ? (
        <Text style={styles.total}>Next episode drops {formatWhenItDrops(vote.next_episode_drops_at)}</Text>
      ) : null}
    </>
  );
}

/** One Option's result: a bar filled to its share, with a check on the Viewer's pick and a trophy on the winner. */
function Result({ option, mine, winner }: { option: VoteOption; mine: boolean; winner: boolean }) {
  const percent = option.percent ?? 0;
  return (
    <View style={[styles.result, (mine || winner) && styles.highlighted]}>
      <View style={[styles.fill, { width: `${percent}%` }, (mine || winner) && styles.highlightedFill]} />
      <View style={styles.resultText}>
        <Text style={styles.resultLabel}>{option.label}</Text>
        {winner || mine ? (
          <View style={styles.tags}>
            {winner ? (
              <View style={styles.tag}>
                <Ionicons name="trophy" size={13} color={colors.accent} />
                <Text style={styles.tagLabel}>Winner</Text>
              </View>
            ) : null}
            {mine ? (
              <View style={styles.tag}>
                <Ionicons name="checkmark-circle" size={14} color={colors.accent} />
                <Text style={styles.tagLabel}>Your pick</Text>
              </View>
            ) : null}
          </View>
        ) : null}
      </View>
      <Text style={styles.percent}>{percent}%</Text>
    </View>
  );
}

const styles = StyleSheet.create({
  overlay: {
    justifyContent: 'center',
    paddingHorizontal: 20,
  },
  scrim: {
    backgroundColor: 'rgba(0, 0, 0, 0.45)',
  },
  card: {
    alignSelf: 'center',
    width: '100%',
    maxWidth: 420,
    gap: 12,
    padding: 20,
    borderRadius: 20,
    backgroundColor: 'rgba(20, 20, 20, 0.92)',
  },
  header: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
  },
  eyebrow: {
    color: colors.accent,
    fontSize: 13,
    fontWeight: '800',
    letterSpacing: 1,
    textTransform: 'uppercase',
  },
  question: {
    color: colors.text,
    fontSize: 20,
    fontWeight: '800',
  },
  option: {
    paddingHorizontal: 16,
    paddingVertical: 16,
    borderRadius: 14,
    borderWidth: 1,
    borderColor: colors.accent,
    backgroundColor: 'rgba(242, 193, 78, 0.12)',
  },
  dimmed: {
    opacity: 0.6,
  },
  optionLabel: {
    color: colors.text,
    fontSize: 17,
    fontWeight: '700',
  },
  error: {
    color: colors.accent,
    fontSize: 14,
    textAlign: 'center',
  },
  notNow: {
    alignSelf: 'center',
    paddingVertical: 4,
  },
  notNowLabel: {
    color: colors.textMuted,
    fontSize: 15,
    fontWeight: '600',
  },
  result: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
    overflow: 'hidden',
    paddingHorizontal: 16,
    paddingVertical: 14,
    borderRadius: 14,
    borderWidth: 1,
    borderColor: colors.border,
    backgroundColor: colors.surface,
  },
  highlighted: {
    borderColor: colors.accent,
  },
  fill: {
    position: 'absolute',
    top: 0,
    bottom: 0,
    left: 0,
    backgroundColor: 'rgba(255, 255, 255, 0.10)',
  },
  highlightedFill: {
    backgroundColor: 'rgba(242, 193, 78, 0.28)',
  },
  resultText: {
    flex: 1,
    gap: 4,
  },
  resultLabel: {
    color: colors.text,
    fontSize: 16,
    fontWeight: '700',
  },
  tags: {
    flexDirection: 'row',
    gap: 10,
  },
  tag: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
  },
  tagLabel: {
    color: colors.accent,
    fontSize: 13,
    fontWeight: '700',
  },
  percent: {
    color: colors.text,
    fontSize: 18,
    fontWeight: '800',
  },
  total: {
    color: colors.textMuted,
    fontSize: 14,
  },
});

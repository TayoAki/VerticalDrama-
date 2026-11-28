import { useCallback, useEffect, useState } from 'react';

import { ApiError } from '@/api/client';
import type { Vote } from '@/api/types';
import { usePlayer } from '@/boundaries/AppProviders';
import { useOfferNotifications } from '@/push/useOfferNotifications';
import { useViewerApi } from '@/session/SessionProvider';

/** The vote card of the playing Episode, as it shows now. */
export type CliffhangerVote =
  /** Before the Cliffhanger, without a Vote, or put away. */
  | { phase: 'hidden' }
  /** Waiting for the Viewer's Ballot, over the paused Episode. */
  | {
      phase: 'asking';
      vote: Vote;
      sending: boolean;
      failed: boolean;
      cast: (optionId: number) => void;
      skip: () => void;
    }
  /** The results: once the Viewer has voted, or the Vote is closed. */
  | { phase: 'results'; vote: Vote; hide: () => void };

/**
 * Drives the vote card of the Episode that is playing. Its Vote loads as the
 * Viewer arrives, and the card appears when the player passes the Cliffhanger
 * (or at the end, if the Cliffhanger is the final second). An open Vote the
 * Viewer hasn't voted in asks for a Ballot and holds playback meanwhile
 * (`onHold(true)`); casting it, or "Not now", lets the Episode play on to its
 * end. A Vote they voted in, or a closed one, shows its results without
 * stopping anything.
 *
 * Mount it only for an Episode whose access is granted and whose playback is
 * loaded, so a Locked episode never offers a Ballot.
 */
export function useCliffhangerVote({
  episodeId,
  cliffhangerAtSeconds,
  onHold,
}: {
  episodeId: number;
  cliffhangerAtSeconds: number;
  /** Told whether the card is holding playback (and auto-advance) for a Ballot. */
  onHold: (holding: boolean) => void;
}): CliffhangerVote {
  const api = useViewerApi();
  const player = usePlayer();
  const offerNotifications = useOfferNotifications();
  const [vote, setVote] = useState<Vote | null>(null);
  const [reached, setReached] = useState(false);
  const [dismissed, setDismissed] = useState(false);
  const [sending, setSending] = useState(false);
  const [failed, setFailed] = useState(false);

  // Load the Vote on arrival, so the card is ready at the Cliffhanger. Without it there is no card.
  useEffect(() => {
    let cancelled = false;
    api.getEpisodeVote(episodeId).then(
      ({ vote: loaded }) => {
        if (!cancelled) {
          setVote(loaded);
        }
      },
      () => {},
    );
    return () => {
      cancelled = true;
    };
  }, [api, episodeId]);

  // The Cliffhanger: the first time update at or past it, or the end if it never came.
  useEffect(() => {
    if (reached) {
      return;
    }
    const stopTimeUpdates = player.onTimeUpdate((seconds) => {
      if (seconds >= cliffhangerAtSeconds) {
        setReached(true);
      }
    });
    const stopEnd = player.onEnd(() => setReached(true));
    return () => {
      stopTimeUpdates();
      stopEnd();
    };
  }, [player, cliffhangerAtSeconds, reached]);

  const revealed = vote !== null && (vote.my_option_id !== null || vote.status === 'closed');
  const phase = vote === null || !reached || dismissed ? 'hidden' : revealed ? 'results' : 'asking';
  const holding = phase === 'asking';

  useEffect(() => {
    onHold(holding);
    return () => onHold(false);
  }, [onHold, holding]);

  const cast = useCallback(
    (optionId: number) => {
      if (vote === null) {
        return;
      }
      setSending(true);
      setFailed(false);
      api.castBallot(vote.id, { option_id: optionId }).then(
        ({ vote: counted }) => {
          setVote(counted);
          // "Your ending dropped" needs notifications: the first Ballot is a moment to ask.
          offerNotifications({ reason: 'ballot' });
        },
        (error: unknown) => {
          if (error instanceof ApiError && (error.status === 409 || error.status === 422)) {
            // Counted already (on another device) or closed meanwhile: show the Vote as it stands.
            api.getEpisodeVote(episodeId).then(
              ({ vote: current }) => (current ? setVote(current) : setDismissed(true)),
              () => setDismissed(true),
            );
            return;
          }
          if (error instanceof ApiError && error.status === 403) {
            // No Episode access any more (Plus ended mid-Episode): no Ballot to offer.
            setDismissed(true);
            return;
          }
          setSending(false);
          setFailed(true);
        },
      );
    },
    [api, episodeId, vote, offerNotifications],
  );

  const putAway = useCallback(() => setDismissed(true), []);

  if (phase === 'asking' && vote) {
    return { phase, vote, sending, failed, cast, skip: putAway };
  }
  if (phase === 'results' && vote) {
    return { phase, vote, hide: putAway };
  }
  return { phase: 'hidden' };
}

import { act, cleanup, screen, userEvent, waitFor } from '@testing-library/react-native';
import { Dimensions } from 'react-native';

import { ApiError } from '@/api/client';
import type { EpisodeAccess, FeedItem, Vote } from '@/api/types';

import { createFakePlayer } from './fake-player';
import { createFakePush } from './fake-push';
import { aFeedItem, aVote, createFakeApi } from './fakes';
import { renderApp } from './render';

/**
 * Miss Malfoid's Episodes as the feed lists them: 1–7 free, 8–20 locked (ids
 * are 100 + number), each flagged as having a Vote.
 */
function missMalfoid(numbers: number[]): FeedItem[] {
  return numbers.map((number) =>
    aFeedItem({
      episode: { number, title: `Episode ${number}`, access: (number <= 7 ? 'granted' : 'locked') as EpisodeAccess },
      series: { id: 1, slug: 'miss-malfoid', title: 'Miss Malfoid', episode_count: 20 },
      has_vote: true,
    }),
  );
}

/** Notifications are already on, so the primer that follows a first Ballot doesn't cover the feed. */
const notificationsOn = () => createFakePush({ permission: 'granted' });

const QUESTION = 'Paired with Harry for the year. What does she do?';

/** Renders For You on episode 1 (Cliffhanger at 55 s) with its Vote, and waits for it to play. */
async function watchEpisodeOne(vote: Vote = aVote(), feed = missMalfoid([1, 2])) {
  const api = createFakeApi({ feed, votes: { 101: vote }, playback: { 101: { cliffhanger_at_seconds: 55 } } });
  const player = createFakePlayer();
  await renderApp({ api, player, push: notificationsOn() });
  await waitFor(() => expect(player.isPlaying()).toBe(true));
  return { api, player };
}

describe('Fan votes', () => {
  it('asks what happens next at the Cliffhanger, over the paused Episode', async () => {
    const { player } = await watchEpisodeOne();

    await player.emitTimeUpdate(54);
    expect(screen.queryByText(QUESTION)).not.toBeOnTheScreen();

    await player.emitTimeUpdate(55.2);

    expect(await screen.findByText(QUESTION)).toBeOnTheScreen();
    expect(screen.getByRole('button', { name: '“Professor, I want a new partner.”' })).toBeOnTheScreen();
    expect(screen.getByRole('button', { name: 'She shrinks his ego. Literally.' })).toBeOnTheScreen();
    expect(player.isPlaying()).toBe(false);
  });

  it('shows the results in place once the Viewer votes, and plays on', async () => {
    const { api, player } = await watchEpisodeOne(
      aVote({
        id: 7,
        options: [
          { id: 11, label: '“Professor, I want a new partner.”', ballot_count: 2 },
          { id: 12, label: 'She shrinks his ego. Literally.', ballot_count: 4 },
        ],
      }),
    );
    const user = userEvent.setup();
    await player.emitTimeUpdate(55);

    await user.press(await screen.findByRole('button', { name: '“Professor, I want a new partner.”' }));

    expect(api.castBallot).toHaveBeenCalledWith(expect.any(String), 7, { option_id: 11 });
    expect(await screen.findByText('43%')).toBeOnTheScreen();
    expect(screen.getByText('57%')).toBeOnTheScreen();
    expect(screen.getByText('Your pick')).toBeOnTheScreen();
    expect(screen.getByText('7 fans voted')).toBeOnTheScreen();
    // In place: the same card, with no Options left to press.
    expect(screen.getByText(QUESTION)).toBeOnTheScreen();
    expect(screen.queryByRole('button', { name: 'She shrinks his ego. Literally.' })).not.toBeOnTheScreen();
    expect(player.isPlaying()).toBe(true);
  });

  it('plays on without a Ballot when the Viewer says Not now', async () => {
    const { api, player } = await watchEpisodeOne();
    const user = userEvent.setup();
    await player.emitTimeUpdate(55);

    await user.press(await screen.findByRole('button', { name: 'Not now' }));

    expect(screen.queryByText(QUESTION)).not.toBeOnTheScreen();
    expect(player.isPlaying()).toBe(true);
    expect(api.castBallot).not.toHaveBeenCalled();
    // Once put away, the card stays away for the rest of the Episode.
    await player.emitTimeUpdate(56);
    expect(screen.queryByText(QUESTION)).not.toBeOnTheScreen();
  });

  it('lets the Viewer swipe on to the next Episode without voting', async () => {
    const [first, second] = missMalfoid([1, 2]);
    const { player } = await watchEpisodeOne(aVote(), [first!, { ...second!, has_vote: false }]);
    const user = userEvent.setup();
    await player.emitTimeUpdate(55);
    expect(await screen.findByText(QUESTION)).toBeOnTheScreen();

    await swipeToPage(user, 1);

    expect(await screen.findByText('EP 2 of 20')).toBeOnTheScreen();
    await waitFor(() => expect(player.source?.url).toBe('https://bunny.test/episode-102/playlist.m3u8'));
    expect(player.isPlaying()).toBe(true);
    expect(screen.queryByText(QUESTION)).not.toBeOnTheScreen();
  });

  it('never offers a Vote on a Locked episode to a Viewer without Plus', async () => {
    const api = createFakeApi({ feed: missMalfoid([7, 8]), votes: { 107: aVote({ id: 7 }), 108: aVote({ id: 8 }) } });
    const player = createFakePlayer();
    const user = userEvent.setup();
    await renderApp({ api, player, push: notificationsOn() });
    await waitFor(() => expect(player.isPlaying()).toBe(true));

    await swipeToPage(user, 1);
    // Episode 8 opens the paywall instead of playing (ticket 05).
    await waitFor(() => expect(screen).toHavePathname('/paywall'));
    await player.emitTimeUpdate(55);
    await player.emitEnd(58);

    expect(screen.queryByText(QUESTION)).not.toBeOnTheScreen();
    expect(api.getEpisodeVote.mock.calls.map(([, episodeId]) => episodeId)).not.toContain(108);
    expect(api.castBallot).not.toHaveBeenCalled();
  });

  it('shows a closed Vote’s winning Option at the Cliffhanger, without stopping the Episode', async () => {
    const { player } = await watchEpisodeOne(
      aVote({
        status: 'closed',
        options: [
          { id: 11, label: '“Professor, I want a new partner.”', ballot_count: 1 },
          { id: 12, label: 'She shrinks his ego. Literally.', ballot_count: 3 },
        ],
        winning_option_id: 12,
      }),
    );

    await player.emitTimeUpdate(55);

    expect(await screen.findByText('Voting closed')).toBeOnTheScreen();
    expect(screen.getByText('Winner')).toBeOnTheScreen();
    expect(screen.getByText('25%')).toBeOnTheScreen();
    expect(screen.getByText('75%')).toBeOnTheScreen();
    expect(screen.getByText('4 fans voted')).toBeOnTheScreen();
    expect(screen.queryByText('Your pick')).not.toBeOnTheScreen();
    expect(screen.queryByRole('button', { name: 'She shrinks his ego. Literally.' })).not.toBeOnTheScreen();
    expect(player.isPlaying()).toBe(true);
  });

  it('says when the next episode drops under the results', async () => {
    const inThreeDays = new Date(Date.now() + 3 * 24 * 60 * 60 * 1000).toISOString();
    const { player } = await watchEpisodeOne(aVote({ my_option_id: 12, next_episode_drops_at: inThreeDays }));

    await player.emitTimeUpdate(55);

    expect(await screen.findByText('6 fans voted')).toBeOnTheScreen();
    expect(screen.getByText('Next episode drops in 3 days')).toBeOnTheScreen();
  });

  it('gives the date when the next episode drops more than a week away', async () => {
    const { player } = await watchEpisodeOne(aVote({ my_option_id: 12, next_episode_drops_at: '2099-01-15T17:00:00.000000Z' }));

    await player.emitTimeUpdate(55);

    expect(await screen.findByText('Next episode drops Jan 15')).toBeOnTheScreen();
  });

  it('says nothing about the next episode when none is scheduled', async () => {
    const { player } = await watchEpisodeOne(aVote({ my_option_id: 12 }));

    await player.emitTimeUpdate(55);

    expect(await screen.findByText('6 fans voted')).toBeOnTheScreen();
    expect(screen.queryByText(/^Next episode drops/)).not.toBeOnTheScreen();
  });

  it('says “You voted for this” on the Episode that resolves a Vote the Viewer’s pick won', async () => {
    const feed = missMalfoid([1, 2]).map((item) => (item.episode.number === 1 ? { ...item, voted_for_this: true } : item));
    await watchEpisodeOne(aVote(), feed);

    expect(screen.getByText('You voted for this')).toBeOnTheScreen();
  });

  it('says nothing of the kind on other Episodes', async () => {
    await watchEpisodeOne();

    expect(screen.queryByText('You voted for this')).not.toBeOnTheScreen();
  });

  it('shows the Viewer’s earlier pick instead of asking again', async () => {
    const { api, player } = await watchEpisodeOne(aVote({ my_option_id: 12 }));

    await player.emitTimeUpdate(55);

    expect(await screen.findByText('Your pick')).toBeOnTheScreen();
    expect(screen.getByText('6 fans voted')).toBeOnTheScreen();
    expect(player.isPlaying()).toBe(true);
    expect(api.castBallot).not.toHaveBeenCalled();
  });

  it('has no card for an Episode without a Vote', async () => {
    const api = createFakeApi({ feed: missMalfoid([1, 2]).map((item) => ({ ...item, has_vote: false })) });
    const player = createFakePlayer();
    await renderApp({ api, player, push: notificationsOn() });
    await waitFor(() => expect(player.isPlaying()).toBe(true));

    await player.emitTimeUpdate(55);

    expect(api.getEpisodeVote).not.toHaveBeenCalled();
    expect(player.isPlaying()).toBe(true);
  });

  it('keeps the Episode paused under the card when the Viewer leaves For You and comes back', async () => {
    const { player } = await watchEpisodeOne();
    const user = userEvent.setup();
    await player.emitTimeUpdate(55);
    expect(await screen.findByText(QUESTION)).toBeOnTheScreen();

    await user.press(screen.getByRole('button', { name: /Discover/ }));
    expect(await screen.findByRole('heading', { name: 'Discover' })).toBeOnTheScreen();
    await user.press(screen.getByRole('button', { name: /For You/ }));

    expect(await screen.findByText(QUESTION)).toBeOnTheScreen();
    expect(player.isPlaying()).toBe(false);
  });

  it('shows the results when the Ballot was already counted, on another device', async () => {
    const { api, player } = await watchEpisodeOne();
    const user = userEvent.setup();
    await player.emitTimeUpdate(55);
    api.castBallot.mockRejectedValueOnce(new ApiError(409, { message: 'You already voted.' }));
    api.getEpisodeVote.mockResolvedValueOnce({
      vote: aVote({
        options: [
          { id: 11, label: '“Professor, I want a new partner.”', ballot_count: 3, percent: 43 },
          { id: 12, label: 'She shrinks his ego. Literally.', ballot_count: 4, percent: 57 },
        ],
        my_option_id: 12,
        total_ballots: 7,
      }),
    });

    await user.press(await screen.findByRole('button', { name: '“Professor, I want a new partner.”' }));

    expect(await screen.findByText('Your pick')).toBeOnTheScreen();
    expect(screen.getByText('57%')).toBeOnTheScreen();
    expect(player.isPlaying()).toBe(true);
  });

  it('lets the Viewer try again when their Ballot doesn’t go through', async () => {
    const { api, player } = await watchEpisodeOne();
    const user = userEvent.setup();
    await player.emitTimeUpdate(55);
    api.castBallot.mockRejectedValueOnce(new TypeError('Network request failed'));

    await user.press(await screen.findByRole('button', { name: 'She shrinks his ego. Literally.' }));

    expect(await screen.findByText('Your vote didn’t go through. Try again.')).toBeOnTheScreen();
    expect(player.isPlaying()).toBe(false);

    await user.press(screen.getByRole('button', { name: 'She shrinks his ego. Literally.' }));

    expect(await screen.findByText('Your pick')).toBeOnTheScreen();
    expect(screen.getByText('71%')).toBeOnTheScreen();
    expect(player.isPlaying()).toBe(true);
  });

  describe('handing back to auto-advance', () => {
    // The countdown runs on fake timers, switched on once the Episode plays
    // (see for-you.test.tsx).
    afterEach(async () => {
      await cleanup();
      jest.useRealTimers();
    });

    it('plays the rest of the Episode after the Ballot, then counts down to the next with the results still up', async () => {
      const { player } = await watchEpisodeOne();
      const user = userEvent.setup();
      await player.emitTimeUpdate(55);
      await user.press(await screen.findByRole('button', { name: 'She shrinks his ego. Literally.' }));
      expect(await screen.findByText('Your pick')).toBeOnTheScreen();
      jest.useFakeTimers();

      await player.emitTimeUpdate(57);
      await player.emitEnd(58.6);

      expect(screen.getByText('Next episode in 3')).toBeOnTheScreen();
      expect(screen.getByText('Your pick')).toBeOnTheScreen();
      for (const _second of [3, 2, 1]) {
        await act(() => jest.advanceTimersByTime(1000));
      }
      expect(await screen.findByText('EP 2 of 20')).toBeOnTheScreen();
      await waitFor(() => expect(player.source?.url).toBe('https://bunny.test/episode-102/playlist.m3u8'));
    });

    it('asks at the end when the Cliffhanger is the final second, and the next Episode waits for the Ballot', async () => {
      const api = createFakeApi({
        feed: missMalfoid([1, 2]),
        votes: { 101: aVote() },
        playback: { 101: { cliffhanger_at_seconds: 59 } },
      });
      const player = createFakePlayer();
      await renderApp({ api, player, push: notificationsOn() });
      await waitFor(() => expect(player.isPlaying()).toBe(true));
      await waitFor(() => expect(api.getEpisodeVote).toHaveBeenCalled());
      jest.useFakeTimers();
      const user = userEvent.setup({ advanceTimers: jest.advanceTimersByTime });

      await player.emitTimeUpdate(58);
      await player.emitEnd(58.6);

      expect(screen.getByText(QUESTION)).toBeOnTheScreen();
      expect(screen.queryByText(/^Next episode in/)).not.toBeOnTheScreen();
      await act(() => jest.advanceTimersByTime(5000));
      expect(screen.getByText('EP 1 of 20')).toBeOnTheScreen();

      await user.press(screen.getByRole('button', { name: '“Professor, I want a new partner.”' }));

      expect(await screen.findByText('Your pick')).toBeOnTheScreen();
      expect(screen.getByText('Next episode in 3')).toBeOnTheScreen();
      for (const _second of [3, 2, 1]) {
        await act(() => jest.advanceTimersByTime(1000));
      }
      expect(await screen.findByText('EP 2 of 20')).toBeOnTheScreen();
    });
  });
});

type User = ReturnType<typeof userEvent.setup>;

const PAGE = Dimensions.get('window').height;

/** Swipes the feed until `page` (0 is the first) settles on screen. */
async function swipeToPage(user: User, page: number) {
  await user.scrollTo(screen.getByLabelText('For You feed'), {
    y: page * PAGE - PAGE / 2,
    momentumY: page * PAGE,
    layoutMeasurement: { width: 390, height: PAGE },
    contentSize: { width: 390, height: PAGE * 20 },
  });
}

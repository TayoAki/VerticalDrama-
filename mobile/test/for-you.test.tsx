import { act, cleanup, screen, userEvent, waitFor } from '@testing-library/react-native';
import { Dimensions } from 'react-native';

import type { EpisodeAccess, FeedItem } from '@/api/types';
import { createMemoryStorage } from '@/boundaries/storage';

import { createFakePlayer } from './fake-player';
import { aFeedItem, createFakeApi } from './fakes';
import { renderApp } from './render';

/** Miss Malfoid's Episodes as the feed lists them: 1–7 free, 8–20 locked (ids are 100 + number). */
function missMalfoid(numbers: number[]): FeedItem[] {
  return numbers.map((number) =>
    aFeedItem({
      episode: { number, title: `Episode ${number}`, access: (number <= 7 ? 'granted' : 'locked') as EpisodeAccess },
      series: {
        id: 1,
        slug: 'miss-malfoid',
        title: 'Miss Malfoid',
        world: 'Harry Potter',
        trope_label: 'Enemies to lovers',
        episode_count: 20,
      },
    }),
  );
}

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

/** The Episode ids playback was asked for, in order. */
function playbackRequests(api: ReturnType<typeof createFakeApi>): number[] {
  return api.startPlayback.mock.calls.map(([, episodeId]) => episodeId);
}

describe('For You', () => {
  it('opens straight into episode 1 and plays it full-screen', async () => {
    const player = createFakePlayer();
    await renderApp({ api: createFakeApi({ feed: missMalfoid([1, 2, 3]) }), player });

    expect(await screen.findByText('EP 1 of 20')).toBeOnTheScreen();
    expect(screen.getByText('Miss Malfoid')).toBeOnTheScreen();
    expect(screen.getByText('Harry Potter fan fiction · Enemies to lovers')).toBeOnTheScreen();
    await waitFor(() => expect(player.isPlaying()).toBe(true));
    expect(player.source).toEqual({ url: 'https://bunny.test/episode-101/playlist.m3u8', startAtSeconds: 0 });
  });

  it('plays the next Episode when the Viewer swipes up, fetched while the last one played', async () => {
    const api = createFakeApi({ feed: missMalfoid([1, 2, 3]) });
    const player = createFakePlayer();
    const user = userEvent.setup();
    await renderApp({ api, player });
    await waitFor(() => expect(player.isPlaying()).toBe(true));
    await waitFor(() => expect(playbackRequests(api)).toEqual([101, 102]));

    await swipeToPage(user, 1);

    expect(await screen.findByText('EP 2 of 20')).toBeOnTheScreen();
    expect(screen.queryByText('EP 1 of 20')).not.toBeOnTheScreen();
    await waitFor(() =>
      expect(player.source).toEqual({ url: 'https://bunny.test/episode-102/playlist.m3u8', startAtSeconds: 0 }),
    );
    expect(player.isPlaying()).toBe(true);
    await waitFor(() => expect(playbackRequests(api)).toEqual([101, 102, 103]));
  });

  describe('when an Episode ends', () => {
    // The countdown runs on fake timers, switched on once the Episode plays
    // (renderRouter stalls when they're on from the start). The app unmounts
    // while they're still on, since timers it left on the fake clock would
    // never fire on the real one.
    afterEach(async () => {
      await cleanup();
      jest.useRealTimers();
    });

    /** Renders For You and lets the first Episode start before the clock is faked. */
    async function playUntilEnd(feed: FeedItem[]) {
      const api = createFakeApi({ feed });
      const player = createFakePlayer();
      await renderApp({ api, player });
      await waitFor(() => expect(player.isPlaying()).toBe(true));
      jest.useFakeTimers();
      await player.emitEnd(58.6);
      return { api, player };
    }

    it('starts the next one after a 3-second countdown', async () => {
      const { player } = await playUntilEnd(missMalfoid([1, 2]));

      expect(screen.getByText('Next episode in 3')).toBeOnTheScreen();
      await act(() => jest.advanceTimersByTime(1000));
      expect(screen.getByText('Next episode in 2')).toBeOnTheScreen();
      await act(() => jest.advanceTimersByTime(2000));

      expect(await screen.findByText('EP 2 of 20')).toBeOnTheScreen();
      expect(screen.queryByText(/^Next episode in/)).not.toBeOnTheScreen();
      await waitFor(() => expect(player.source?.url).toBe('https://bunny.test/episode-102/playlist.m3u8'));
      expect(player.isPlaying()).toBe(true);
    });

    it('stays put when the Viewer cancels the countdown', async () => {
      const { player } = await playUntilEnd(missMalfoid([1, 2]));
      const user = userEvent.setup({ advanceTimers: jest.advanceTimersByTime });

      await user.press(screen.getByRole('button', { name: 'Cancel' }));
      await act(() => jest.advanceTimersByTime(5000));

      expect(screen.queryByText(/^Next episode in/)).not.toBeOnTheScreen();
      expect(screen.getByText('EP 1 of 20')).toBeOnTheScreen();
      expect(player.source?.url).toBe('https://bunny.test/episode-101/playlist.m3u8');
    });

    it('saves the Episode as completed', async () => {
      const { api } = await playUntilEnd(missMalfoid([1, 2]));

      expect(api.saveProgress).toHaveBeenLastCalledWith(expect.any(String), 101, {
        position_seconds: 58,
        completed: true,
      });
    });

    it('has nothing to count down to after the last Episode in the feed', async () => {
      await playUntilEnd(missMalfoid([7]));

      expect(screen.queryByText(/^Next episode in/)).not.toBeOnTheScreen();
    });
  });

  it('saves progress about every 5 seconds while an Episode plays', async () => {
    const api = createFakeApi({ feed: missMalfoid([1, 2]) });
    const player = createFakePlayer();
    await renderApp({ api, player });
    await waitFor(() => expect(player.isPlaying()).toBe(true));

    for (const seconds of [1, 2, 3, 4]) {
      await player.emitTimeUpdate(seconds);
    }
    expect(api.saveProgress).not.toHaveBeenCalled();

    for (const seconds of [5, 6, 7, 8, 9, 10.2]) {
      await player.emitTimeUpdate(seconds);
    }

    expect(api.saveProgress.mock.calls.map(([, episodeId, body]) => [episodeId, body])).toEqual([
      [101, { position_seconds: 5, completed: false }],
      [101, { position_seconds: 10, completed: false }],
    ]);
  });

  it('pauses and saves progress when the Viewer taps the video, and plays on the next tap', async () => {
    const api = createFakeApi({ feed: missMalfoid([1, 2]) });
    const player = createFakePlayer();
    const user = userEvent.setup();
    await renderApp({ api, player });
    await waitFor(() => expect(player.isPlaying()).toBe(true));
    await player.emitTimeUpdate(3.4);

    await user.press(screen.getByRole('button', { name: 'Pause' }));

    expect(player.isPlaying()).toBe(false);
    expect(api.saveProgress).toHaveBeenLastCalledWith(expect.any(String), 101, {
      position_seconds: 3,
      completed: false,
    });

    await user.press(screen.getByRole('button', { name: 'Play' }));

    expect(player.isPlaying()).toBe(true);
  });

  it('pauses and saves progress when the Viewer leaves For You', async () => {
    const api = createFakeApi({ feed: missMalfoid([1, 2]) });
    const player = createFakePlayer();
    const user = userEvent.setup();
    await renderApp({ api, player });
    await waitFor(() => expect(player.isPlaying()).toBe(true));
    await player.emitTimeUpdate(12);
    await player.emitTimeUpdate(14);

    await user.press(screen.getByRole('button', { name: /Discover/ }));

    expect(await screen.findByRole('heading', { name: 'Discover' })).toBeOnTheScreen();
    expect(player.isPlaying()).toBe(false);
    expect(api.saveProgress).toHaveBeenLastCalledWith(expect.any(String), 101, {
      position_seconds: 14,
      completed: false,
    });
  });

  it('reopens at the Resume point the API returns', async () => {
    const api = createFakeApi({
      feed: missMalfoid([1, 2, 3, 4]),
      playback: { 103: { resume_at_seconds: 21 } },
    });
    const storage = createMemoryStorage();
    const player = createFakePlayer();
    await renderApp({ api, storage, player });
    await waitFor(() => expect(player.isPlaying()).toBe(true));
    await screen.unmount();

    // The Viewer stopped 21 seconds into episode 3, so the feed now starts there.
    api.getFeed.mockResolvedValueOnce({ items: missMalfoid([3, 4]) });
    await renderApp({ api, storage, player });

    expect(await screen.findByText('EP 3 of 20')).toBeOnTheScreen();
    await waitFor(() =>
      expect(player.source).toEqual({ url: 'https://bunny.test/episode-103/playlist.m3u8', startAtSeconds: 21 }),
    );
    expect(player.isPlaying()).toBe(true);
  });

  it('opens at the Episode another screen jumps to', async () => {
    const api = createFakeApi({ feed: missMalfoid([1, 2, 3, 4]) });
    const player = createFakePlayer();
    await renderApp({ api, player, initialUrl: '/?from_episode=103' });

    expect(await screen.findByText('EP 3 of 20')).toBeOnTheScreen();
    expect(api.getFeed).toHaveBeenCalledWith(expect.any(String), { from_episode: 103 });
    await waitFor(() => expect(player.source?.url).toBe('https://bunny.test/episode-103/playlist.m3u8'));
  });

  it('starts the Episode before a Locked one afresh when the Viewer closes the paywall', async () => {
    const api = createFakeApi({ feed: missMalfoid([7, 8]), playback: { 107: { resume_at_seconds: 0 } } });
    const player = createFakePlayer();
    const user = userEvent.setup();
    await renderApp({ api, player });
    await waitFor(() => expect(player.isPlaying()).toBe(true));
    await swipeToPage(user, 1);
    expect(await screen.findByRole('button', { name: 'Close' })).toBeOnTheScreen();
    player.play.mockClear();
    player.load.mockClear();

    await user.press(screen.getByRole('button', { name: 'Close' }));

    expect(await screen.findByText('EP 7 of 20')).toBeOnTheScreen();
    await user.press(await screen.findByRole('button', { name: 'Play' }));
    expect(player.isPlaying()).toBe(true);
    expect(playbackRequests(api)).toEqual([107, 107]);
    // It plays only once the fresh playback has loaded, never the old one first.
    expect(player.play.mock.invocationCallOrder[0]).toBeGreaterThan(player.load.mock.invocationCallOrder[0]!);
  });

  it('opens the paywall instead of playing a Locked episode', async () => {
    const api = createFakeApi({ feed: missMalfoid([7, 8, 9]) });
    const player = createFakePlayer();
    const user = userEvent.setup();
    await renderApp({ api, player });
    await waitFor(() => expect(player.isPlaying()).toBe(true));

    await swipeToPage(user, 1);

    await waitFor(() => expect(screen).toHavePathname('/paywall'));
    expect(screen).toHaveSearchParams({ series_id: '1', episode_number: '8' });
    expect(player.isPlaying()).toBe(false);
    expect(playbackRequests(api)).toEqual([107]);
  });

  it('keeps a Locked episode’s Unlock button when nothing before it can play', async () => {
    const api = createFakeApi({ feed: missMalfoid([8, 9]) });
    const user = userEvent.setup();
    await renderApp({ api });
    await user.press(await screen.findByRole('button', { name: 'Close' }));

    expect(await screen.findByText('Unlock the rest of Miss Malfoid with Headcanon Plus.')).toBeOnTheScreen();
    expect(screen.getByText('EP 8 of 20')).toBeOnTheScreen();

    await user.press(screen.getByRole('button', { name: 'Unlock' }));

    expect(screen).toHavePathname('/paywall');
    expect(screen).toHaveSearchParams({ series_id: '1', episode_number: '8' });
  });

  it('shows the swipe-up hint over the first Episode on the first launch only', async () => {
    const storage = createMemoryStorage();
    const user = userEvent.setup();
    await renderApp({ api: createFakeApi({ feed: missMalfoid([1, 2]) }), storage });

    expect(await screen.findByText('Swipe up for the next episode')).toBeOnTheScreen();
    await swipeToPage(user, 1);
    expect(screen.queryByText('Swipe up for the next episode')).not.toBeOnTheScreen();
    await screen.unmount();

    const player = createFakePlayer();
    await renderApp({ api: createFakeApi({ feed: missMalfoid([1, 2]) }), storage, player });

    await waitFor(() => expect(player.isPlaying()).toBe(true));
    expect(screen.queryByText('Swipe up for the next episode')).not.toBeOnTheScreen();
  });

  it('shows the action rail on every Episode', async () => {
    await renderApp({ api: createFakeApi({ feed: missMalfoid([1, 2]) }) });

    expect(await screen.findByRole('button', { name: 'Like, 0 likes' })).toBeOnTheScreen();
    expect(screen.getByRole('button', { name: 'Save to My List' })).toBeOnTheScreen();
    expect(screen.getByRole('button', { name: '20 episodes' })).toBeOnTheScreen();
    expect(screen.getByRole('button', { name: 'Share' })).toBeOnTheScreen();
  });

  it('says so when no Series is Live yet', async () => {
    await renderApp({ api: createFakeApi() });

    expect(await screen.findByText('New stories are on their way.')).toBeOnTheScreen();
  });

  it('offers to try again when the feed cannot load', async () => {
    const api = createFakeApi({ feed: missMalfoid([1, 2]) });
    api.getFeed.mockRejectedValueOnce(new TypeError('Network request failed'));
    const user = userEvent.setup();
    await renderApp({ api });

    expect(await screen.findByText("Can't load For You")).toBeOnTheScreen();
    await user.press(screen.getByRole('button', { name: 'Try again' }));

    expect(await screen.findByText('EP 1 of 20')).toBeOnTheScreen();
  });
});

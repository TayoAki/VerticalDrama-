import { screen, userEvent, waitFor } from '@testing-library/react-native';
import { Dimensions } from 'react-native';

import type { EpisodeAccess, FeedItem } from '@/api/types';

import { createFakePlayer } from './fake-player';
import { aFeedItem, aSeriesDetail, anEpisode, createFakeApi } from './fakes';
import { renderApp } from './render';

const NUMBERS = Array.from({ length: 10 }, (_, index) => index + 1);

/** Miss Malfoid's dropped Episodes 1–10: 1–7 are free, 8–10 locked (ids are 100 + number). */
function access(number: number): EpisodeAccess {
  return number <= 7 ? 'granted' : 'locked';
}

function feedFrom(first: number): FeedItem[] {
  return NUMBERS.filter((number) => number >= first).map((number) =>
    aFeedItem({ episode: { number, title: `Episode ${number}`, access: access(number) } }),
  );
}

/** For You and the Series page for Miss Malfoid. The feed opens at the Resume point, episode 3. */
function missMalfoidApi() {
  const api = createFakeApi({
    feed: feedFrom(1),
    series: [
      {
        series: aSeriesDetail({ id: 1, slug: 'miss-malfoid', title: 'Miss Malfoid', episode_count: 20 }),
        episodes: NUMBERS.map((number) =>
          anEpisode({ id: 100 + number, number, title: `Episode ${number}`, access: access(number) }),
        ),
      },
    ],
  });
  api.getFeed.mockImplementation(async (_token, { from_episode } = {}) => ({
    items: feedFrom(from_episode === undefined ? 3 : from_episode - 100),
  }));
  return api;
}

type User = ReturnType<typeof userEvent.setup>;

async function openEpisodesSheet(user: User) {
  await user.press(await screen.findByRole('button', { name: '20 episodes' }));
  expect(await screen.findByRole('heading', { name: 'Miss Malfoid' })).toBeOnTheScreen();
}

describe('the episodes sheet', () => {
  it('lists every Episode, free and locked, with the current one highlighted', async () => {
    const user = userEvent.setup();
    await renderApp({ api: missMalfoidApi() });
    expect(await screen.findByText('EP 3 of 20')).toBeOnTheScreen();

    await openEpisodesSheet(user);

    expect(screen.getByRole('button', { name: 'EP 3 · Episode 3 · Playing' })).toBeSelected();
    expect(screen.getByRole('button', { name: 'EP 1 · Episode 1 · Play' })).not.toBeSelected();
    expect(screen.getByRole('button', { name: 'EP 7 · Episode 7 · Play' })).toBeEnabled();
    expect(screen.getByRole('button', { name: 'EP 8 · Episode 8 · Locked' })).toBeEnabled();
    expect(screen.getByRole('button', { name: 'EP 10 · Episode 10 · Locked' })).toBeOnTheScreen();
  });

  it('jumps the feed to a Free episode', async () => {
    const api = missMalfoidApi();
    const player = createFakePlayer();
    const user = userEvent.setup();
    await renderApp({ api, player });
    await waitFor(() => expect(player.source?.url).toBe('https://bunny.test/episode-103/playlist.m3u8'));
    await openEpisodesSheet(user);

    await user.press(screen.getByRole('button', { name: 'EP 1 · Episode 1 · Play' }));

    expect(await screen.findByText('EP 1 of 20')).toBeOnTheScreen();
    expect(screen.queryByRole('heading', { name: 'Miss Malfoid' })).not.toBeOnTheScreen();
    // The sheet closed onto the same For You, rather than opening another above it.
    expect(screen.getAllByLabelText('For You feed', { includeHiddenElements: true })).toHaveLength(1);
    expect(api.getFeed).toHaveBeenLastCalledWith(expect.any(String), { from_episode: 101 });
    await waitFor(() => expect(player.source?.url).toBe('https://bunny.test/episode-101/playlist.m3u8'));
    expect(player.isPlaying()).toBe(true);
  });

  it('jumps back to the Episode the feed was opened at, after the Viewer swiped on', async () => {
    const api = missMalfoidApi();
    const player = createFakePlayer();
    const user = userEvent.setup();
    await renderApp({ api, player, initialUrl: '/?from_episode=101' });
    await waitFor(() => expect(player.isPlaying()).toBe(true));
    const page = Dimensions.get('window').height;
    await user.scrollTo(screen.getByLabelText('For You feed'), {
      y: page / 2,
      momentumY: page,
      layoutMeasurement: { width: 390, height: page },
      contentSize: { width: 390, height: page * 10 },
    });
    await waitFor(() => expect(player.source?.url).toBe('https://bunny.test/episode-102/playlist.m3u8'));
    await openEpisodesSheet(user);

    await user.press(screen.getByRole('button', { name: 'EP 1 · Episode 1 · Play' }));

    expect(await screen.findByText('EP 1 of 20')).toBeOnTheScreen();
    await waitFor(() => expect(player.source?.url).toBe('https://bunny.test/episode-101/playlist.m3u8'));
    expect(player.isPlaying()).toBe(true);
  });

  it('opens the paywall for a Locked episode', async () => {
    const user = userEvent.setup();
    await renderApp({ api: missMalfoidApi() });
    await openEpisodesSheet(user);

    await user.press(screen.getByRole('button', { name: 'EP 8 · Episode 8 · Locked' }));

    expect(screen).toHavePathname('/paywall');
    expect(screen).toHaveSearchParams({ series_id: '1', episode_number: '8' });
  });

  it('closes when the Viewer taps the Episode already playing', async () => {
    const player = createFakePlayer();
    const user = userEvent.setup();
    await renderApp({ api: missMalfoidApi(), player });
    await waitFor(() => expect(player.isPlaying()).toBe(true));
    await openEpisodesSheet(user);

    await user.press(screen.getByRole('button', { name: 'EP 3 · Episode 3 · Playing' }));

    await waitFor(() => expect(screen.queryByRole('heading', { name: 'Miss Malfoid' })).not.toBeOnTheScreen());
    expect(screen.getByText('EP 3 of 20')).toBeOnTheScreen();
    await waitFor(() => expect(player.isPlaying()).toBe(true));
    // It plays on from where it was, rather than loading the Episode again.
    expect(player.load).toHaveBeenCalledTimes(1);
    expect(player.source?.url).toBe('https://bunny.test/episode-103/playlist.m3u8');
  });
});

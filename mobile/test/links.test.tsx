import { act, screen, userEvent, waitFor } from '@testing-library/react-native';
import { router } from 'expo-router';

import { createMemoryStorage } from '@/boundaries/storage';

import { createFakeLinks } from './fake-links';
import { createFakePlayer } from './fake-player';
import { aFeedItem, aSeriesDetail, anEpisode, createFakeApi } from './fakes';
import { renderApp } from './render';

/*
 * Headcanon links (https://{host}/s/{slug}/e/{number}, or headcanon://s/…)
 * open the app on that Episode, and so does Meta's deferred app link on the
 * first launch after installing from an ad.
 */

const missMalfoid = aSeriesDetail({ id: 1, slug: 'miss-malfoid', title: 'Miss Malfoid', episode_count: 20 });

/** Miss Malfoid's first five Episodes (ids are 100 + number), in the feed and on its Series page. */
function linksApi() {
  const numbers = [1, 2, 3, 4, 5];
  return createFakeApi({
    feed: numbers.map((number) => aFeedItem({ episode: { number, title: `Episode ${number}` }, series: missMalfoid })),
    series: [
      {
        series: missMalfoid,
        episodes: numbers.map((number) => anEpisode({ id: 100 + number, number, title: `Episode ${number}` })),
      },
    ],
  });
}

/** The Episode ids playback was asked for, in order. */
function playbackRequests(api: ReturnType<typeof createFakeApi>): number[] {
  return api.startPlayback.mock.calls.map(([, episodeId]) => episodeId);
}

/** The `from_episode` each feed request asked for (undefined: the Resume point). */
function feedRequests(api: ReturnType<typeof createFakeApi>): (number | undefined)[] {
  return api.getFeed.mock.calls.map(([, query]) => query?.from_episode);
}

describe('an Episode link', () => {
  it('opens the app on that Episode', async () => {
    const api = linksApi();
    const player = createFakePlayer();

    await renderApp({ api, player, initialUrl: '/s/miss-malfoid/e/3' });

    expect(await screen.findByText('EP 3 of 20')).toBeOnTheScreen();
    await waitFor(() => expect(player.source?.url).toBe('https://bunny.test/episode-103/playlist.m3u8'));
    expect(player.isPlaying()).toBe(true);
    expect(feedRequests(api)).toEqual([103]);
    expect(playbackRequests(api)[0]).toBe(103);
  });

  it('opens on that Episode while the app is already open, with one For You', async () => {
    const api = linksApi();
    await renderApp({ api });
    expect(await screen.findByText('EP 1 of 20')).toBeOnTheScreen();

    await act(() => router.push('/s/miss-malfoid/e/4'));

    expect(await screen.findByText('EP 4 of 20')).toBeOnTheScreen();
    expect(screen.getAllByLabelText('For You feed', { includeHiddenElements: true })).toHaveLength(1);
    expect(feedRequests(api)).toEqual([undefined, 104]);
  });

  it('opens For You as usual when the app can’t find the Episode', async () => {
    const api = linksApi();

    await renderApp({ api, initialUrl: '/s/miss-malfoid/e/99' });

    expect(await screen.findByText('EP 1 of 20')).toBeOnTheScreen();
    expect(feedRequests(api)).toEqual([undefined]);
  });

  it('opens For You as usual when the app can’t find the Series', async () => {
    const api = linksApi();

    await renderApp({ api, initialUrl: '/s/miss-malfeasance/e/3' });

    expect(await screen.findByText('EP 1 of 20')).toBeOnTheScreen();
    expect(feedRequests(api)).toEqual([undefined]);
  });

  it('offers Try again when the Episode can’t be looked up', async () => {
    const api = linksApi();
    api.getSeries.mockRejectedValueOnce(new TypeError('Network request failed'));

    await renderApp({ api, initialUrl: '/s/miss-malfoid/e/3' });

    expect(await screen.findByText('Can’t open this episode')).toBeOnTheScreen();
    await userEvent.setup().press(screen.getByRole('button', { name: 'Try again' }));

    expect(await screen.findByText('EP 3 of 20')).toBeOnTheScreen();
  });
});

describe('the first launch', () => {
  it('opens the Episode an ad showed, from Meta’s deferred app link, instead of episode 1', async () => {
    const api = linksApi();
    const player = createFakePlayer();
    const links = createFakeLinks({ deferredLink: 'https://headcanon.test/s/miss-malfoid/e/3' });

    await renderApp({ api, player, links });

    expect(await screen.findByText('EP 3 of 20')).toBeOnTheScreen();
    await waitFor(() => expect(player.source?.url).toBe('https://bunny.test/episode-103/playlist.m3u8'));
    // Episode 1 never loaded, let alone played.
    expect(feedRequests(api)).toEqual([103]);
    expect(playbackRequests(api)).not.toContain(101);
  });

  it('understands a deferred link in the app’s own scheme too', async () => {
    const api = linksApi();
    const links = createFakeLinks({ deferredLink: 'headcanon://s/miss-malfoid/e/5' });

    await renderApp({ api, links });

    expect(await screen.findByText('EP 5 of 20')).toBeOnTheScreen();
    expect(feedRequests(api)).toEqual([105]);
  });

  it('opens episode 1 when there is no deferred link', async () => {
    const api = linksApi();
    const player = createFakePlayer();
    const links = createFakeLinks({ deferredLink: null });

    await renderApp({ api, player, links });

    expect(await screen.findByText('EP 1 of 20')).toBeOnTheScreen();
    await waitFor(() => expect(player.source?.url).toBe('https://bunny.test/episode-101/playlist.m3u8'));
    expect(links.getDeferredLink).toHaveBeenCalledTimes(1);
    expect(feedRequests(api)).toEqual([undefined]);
  });

  it('ignores a deferred link that isn’t an Episode link', async () => {
    const api = linksApi();
    const links = createFakeLinks({ deferredLink: 'https://headcanon.test/discover' });

    await renderApp({ api, links });

    expect(await screen.findByText('EP 1 of 20')).toBeOnTheScreen();
    expect(feedRequests(api)).toEqual([undefined]);
  });

  it('asks for the deferred link only once, so later launches open at the Resume point', async () => {
    const api = linksApi();
    const storage = createMemoryStorage();
    const firstLinks = createFakeLinks({ deferredLink: null });
    await renderApp({ api, storage, links: firstLinks });
    expect(await screen.findByText('EP 1 of 20')).toBeOnTheScreen();
    await screen.unmount();

    const laterLinks = createFakeLinks({ deferredLink: 'https://headcanon.test/s/miss-malfoid/e/3' });
    await renderApp({ api, storage, links: laterLinks });

    expect(await screen.findByText('EP 1 of 20')).toBeOnTheScreen();
    expect(laterLinks.getDeferredLink).not.toHaveBeenCalled();
  });

  it('lets a link that opened the app win over the deferred link', async () => {
    const api = linksApi();
    const links = createFakeLinks({ deferredLink: 'https://headcanon.test/s/miss-malfoid/e/5' });

    await renderApp({ api, links, initialUrl: '/s/miss-malfoid/e/2' });

    expect(await screen.findByText('EP 2 of 20')).toBeOnTheScreen();
    expect(links.getDeferredLink).not.toHaveBeenCalled();
    expect(feedRequests(api)).toEqual([102]);
  });
});

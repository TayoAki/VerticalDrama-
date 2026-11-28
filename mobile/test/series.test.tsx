import { screen, userEvent } from '@testing-library/react-native';

import { aFeedItem, aSeriesDetail, anEpisode, createFakeApi } from './fakes';
import { renderApp } from './render';

const missMalfoid = aSeriesDetail({
  slug: 'miss-malfoid',
  title: 'Miss Malfoid',
  world: 'Harry Potter',
  trope_label: 'Enemies to lovers',
  synopsis: 'Eighth year at Hogwarts. The Malfoy heiress keeps falling into Harry Potter’s arms.',
  poster_url: 'https://headcanon.test/storage/posters/miss-malfoid.jpg',
  episode_count: 3,
});

function seriesApi() {
  return createFakeApi({
    feed: [1, 2, 3].map((number) =>
      aFeedItem({ episode: { id: 100 + number, number, title: `Episode ${number}` }, series: missMalfoid }),
    ),
    series: [
      {
        series: missMalfoid,
        episodes: [
          anEpisode({ id: 101, number: 1, title: 'Accident #1', access: 'granted' }),
          anEpisode({ id: 108, number: 8, title: 'The Howler', access: 'locked' }),
          anEpisode({ id: 109, number: 9, title: 'Madly in Love', access: 'unavailable' }),
        ],
      },
      {
        series: aSeriesDetail({
          slug: 'family-business',
          title: 'Family Business',
          world: 'Supernatural',
          trope_label: 'Found family',
          status: 'coming_soon',
          drops_at: '2027-01-15T12:00:00.000000Z',
          episode_count: 0,
        }),
        episodes: [],
      },
    ],
  });
}

describe('the Series page', () => {
  it('shows the poster, World, Trope and synopsis', async () => {
    await renderApp({ api: seriesApi(), initialUrl: '/series/miss-malfoid' });

    expect(await screen.findByRole('heading', { name: 'Miss Malfoid' })).toBeOnTheScreen();
    expect(screen.getByRole('image', { name: 'Miss Malfoid poster' })).toHaveProp('source', {
      uri: 'https://headcanon.test/storage/posters/miss-malfoid.jpg',
    });
    expect(screen.getByText('Harry Potter · Enemies to lovers')).toBeOnTheScreen();
    expect(screen.getByText('Live · 3 episodes')).toBeOnTheScreen();
    expect(
      screen.getByText('Eighth year at Hogwarts. The Malfoy heiress keeps falling into Harry Potter’s arms.'),
    ).toBeOnTheScreen();
  });

  it('carries the fan-fiction notice', async () => {
    await renderApp({ api: seriesApi(), initialUrl: '/series/miss-malfoid' });

    expect(
      await screen.findByText(
        'Unofficial fan work. Not affiliated with or endorsed by the rights holders. Made with AI. All characters are 18+.',
      ),
    ).toBeOnTheScreen();
  });

  it('marks each Episode as playable, locked or not available yet', async () => {
    await renderApp({ api: seriesApi(), initialUrl: '/series/miss-malfoid' });

    expect(await screen.findByRole('button', { name: 'EP 1 · Accident #1 · Play' })).toBeEnabled();
    expect(screen.getByRole('button', { name: 'EP 8 · The Howler · Locked' })).toBeOnTheScreen();
    expect(screen.getByRole('button', { name: 'EP 9 · Madly in Love · Not available yet' })).toBeDisabled();
  });

  it('opens a playable Episode in For You', async () => {
    const user = userEvent.setup();
    await renderApp({ api: seriesApi(), initialUrl: '/series/miss-malfoid' });

    await user.press(await screen.findByRole('button', { name: 'EP 1 · Accident #1 · Play' }));

    expect(await screen.findByText('EP 1 of 3')).toBeOnTheScreen();
    expect(screen).toHavePathname('/');
    expect(screen).toHaveSearchParams({ from_episode: '101', jump: expect.any(String) });
  });

  it('opens a playable Episode in the For You tab it came from, not a second one on top', async () => {
    const api = seriesApi();
    api.getDiscover.mockResolvedValue({
      sections: [{ trope: 'enemies_to_lovers', label: 'Enemies to lovers', series: [missMalfoid] }],
    });
    // The Viewer's Resume point is episode 2.
    api.getFeed.mockResolvedValueOnce({
      items: [aFeedItem({ episode: { id: 102, number: 2, title: 'Episode 2' }, series: missMalfoid })],
    });
    const user = userEvent.setup();
    await renderApp({ api });
    expect(await screen.findByText('EP 2 of 3')).toBeOnTheScreen();
    await user.press(screen.getByRole('button', { name: /Discover/ }));
    await user.press(await screen.findByRole('link', { name: /^Miss Malfoid/ }));

    await user.press(await screen.findByRole('button', { name: 'EP 1 · Accident #1 · Play' }));

    expect(await screen.findByText('EP 1 of 3')).toBeOnTheScreen();
    expect(screen.getAllByLabelText('For You feed', { includeHiddenElements: true })).toHaveLength(1);
  });

  it('opens the paywall for a Locked episode', async () => {
    const user = userEvent.setup();
    await renderApp({ api: seriesApi(), initialUrl: '/series/miss-malfoid' });

    await user.press(await screen.findByRole('button', { name: 'EP 8 · The Howler · Locked' }));

    expect(screen).toHavePathname('/paywall');
    expect(screen).toHaveSearchParams({ series_id: String(missMalfoid.id), episode_number: '8' });
  });

  it('shows a Coming soon Series with its Drop date and no Episodes yet', async () => {
    await renderApp({ api: seriesApi(), initialUrl: '/series/family-business' });

    expect(await screen.findByRole('heading', { name: 'Family Business' })).toBeOnTheScreen();
    expect(screen.getByText('Coming soon · Drops Jan 15')).toBeOnTheScreen();
    expect(screen.getByText('Episodes arrive on the Drop date.')).toBeOnTheScreen();
    expect(screen.queryByRole('button', { name: /^EP / })).not.toBeOnTheScreen();
  });

  it('says when a Series does not exist', async () => {
    await renderApp({ api: seriesApi(), initialUrl: '/series/no-such-series' });

    expect(await screen.findByText('This Series isn’t available.')).toBeOnTheScreen();
  });

  it('offers to try again when the Series cannot load', async () => {
    const api = seriesApi();
    api.getSeries.mockRejectedValueOnce(new TypeError('Network request failed'));
    const user = userEvent.setup();
    await renderApp({ api, initialUrl: '/series/miss-malfoid' });

    expect(await screen.findByText("Can't load this Series")).toBeOnTheScreen();
    await user.press(screen.getByRole('button', { name: 'Try again' }));

    expect(await screen.findByRole('heading', { name: 'Miss Malfoid' })).toBeOnTheScreen();
  });
});

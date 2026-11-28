import { screen, userEvent, waitFor, within } from '@testing-library/react-native';

import { ApiError } from '@/api/client';

import { expectAccessibleNames } from './accessible-names';
import { createFakePlayer } from './fake-player';
import { aFeedItem, aSeriesCard, aSeriesDetail, anEpisode, createFakeApi } from './fakes';
import { renderApp } from './render';

const missMalfoid = aSeriesCard({ id: 1, slug: 'miss-malfoid', title: 'Miss Malfoid', world: 'Harry Potter' });
const theDuelist = aSeriesCard({
  id: 2,
  slug: 'the-duelist',
  title: 'The Duelist',
  world: 'Harry Potter',
  status: 'coming_soon',
  drops_at: '2027-02-12T12:00:00.000000Z',
  episode_count: 0,
});

describe('My List', () => {
  it('shows the saved Series, most recently saved first', async () => {
    await renderApp({ api: createFakeApi({ myList: [theDuelist, missMalfoid] }), initialUrl: '/my-list' });

    expect(await screen.findByRole('heading', { name: 'My List' })).toBeOnTheScreen();
    await waitFor(() =>
      expectAccessibleNames(screen.getAllByRole('link'), [
        'The Duelist, Harry Potter, Enemies to lovers, Coming soon, drops Feb 12',
        'Miss Malfoid, Harry Potter, Enemies to lovers, Live, 20 episodes',
      ]),
    );
  });

  it('shows each saved Series’ poster, World and Trope', async () => {
    const familyBusiness = aSeriesCard({
      id: 3,
      slug: 'family-business',
      title: 'Family Business',
      world: 'Supernatural',
      trope: 'found_family',
      trope_label: 'Found family',
      poster_url: 'https://headcanon.test/storage/posters/family-business.jpg',
    });
    await renderApp({ api: createFakeApi({ myList: [familyBusiness] }), initialUrl: '/my-list' });

    const card = await screen.findByRole('link', { name: /^Family Business/ });
    expect(within(card).getByText('Supernatural')).toBeOnTheScreen();
    expect(within(card).getByText('Found family')).toBeOnTheScreen();
    expect(within(card).getByRole('img', { name: 'Family Business poster' })).toBeOnTheScreen();
  });

  it('says how to fill it while it’s empty', async () => {
    await renderApp({ initialUrl: '/my-list' });

    expect(await screen.findByText('Nothing saved yet')).toBeOnTheScreen();
    expect(screen.getByText('Tap Save while you watch to keep a Series here.')).toBeOnTheScreen();
  });

  it('opens a Series page, which plays its Episodes in For You', async () => {
    const player = createFakePlayer();
    const api = createFakeApi({
      myList: [missMalfoid],
      feed: [1, 2].map((number) => aFeedItem({ episode: { number }, series: missMalfoid })),
      series: [{ series: aSeriesDetail({ ...missMalfoid }), episodes: [anEpisode({ id: 102, number: 2 })] }],
    });
    const user = userEvent.setup();
    await renderApp({ api, player, initialUrl: '/discover' });
    await user.press(await screen.findByRole('button', { name: 'My List' }));

    await user.press(await screen.findByRole('link', { name: /^Miss Malfoid/ }));
    await user.press(await screen.findByRole('button', { name: 'EP 2 · Episode 2 · Play' }));

    expect(await screen.findByText('EP 2 of 20')).toBeOnTheScreen();
    // Back on the one For You, with My List and the Series page closed.
    expect(screen.getAllByLabelText('For You feed', { includeHiddenElements: true })).toHaveLength(1);
    expect(screen.queryByRole('heading', { name: 'My List' })).not.toBeOnTheScreen();
    await waitFor(() => expect(player.source?.url).toBe('https://bunny.test/episode-102/playlist.m3u8'));
  });

  it('offers Try again when it can’t load', async () => {
    const api = createFakeApi({ myList: [missMalfoid] });
    api.getMyList.mockRejectedValueOnce(new ApiError(500, { message: 'Server Error' }));
    const user = userEvent.setup();
    await renderApp({ api, initialUrl: '/my-list' });

    await user.press(await screen.findByRole('button', { name: 'Try again' }));

    expect(await screen.findByRole('link', { name: /^Miss Malfoid/ })).toBeOnTheScreen();
  });
});

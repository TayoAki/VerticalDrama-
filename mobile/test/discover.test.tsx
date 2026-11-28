import { screen, userEvent, within } from '@testing-library/react-native';

import { expectAccessibleNames } from './accessible-names';
import { aSeriesCard, aSeriesDetail, createFakeApi } from './fakes';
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
const familyBusiness = aSeriesCard({
  id: 3,
  slug: 'family-business',
  title: 'Family Business',
  world: 'Supernatural',
  trope: 'found_family',
  trope_label: 'Found family',
  status: 'coming_soon',
  drops_at: '2027-01-15T12:00:00.000000Z',
  episode_count: 0,
});

function playbookCatalogue() {
  return createFakeApi({
    discover: [
      { trope: 'enemies_to_lovers', label: 'Enemies to lovers', series: [missMalfoid, theDuelist] },
      { trope: 'found_family', label: 'Found family', series: [familyBusiness] },
    ],
    series: [{ series: aSeriesDetail({ ...missMalfoid }), episodes: [] }],
  });
}

describe('Discover', () => {
  it('lists Series in a section per Trope, Live before Coming soon', async () => {
    await renderApp({ api: playbookCatalogue(), initialUrl: '/discover' });

    expectAccessibleNames(await screen.findAllByRole('heading'), ['Discover', 'Enemies to lovers', 'Found family']);
    expectAccessibleNames(screen.getAllByRole('link'), [
      'Miss Malfoid, Harry Potter, Enemies to lovers, Live, 20 episodes',
      'The Duelist, Harry Potter, Enemies to lovers, Coming soon, drops Feb 12',
      'Family Business, Supernatural, Found family, Coming soon, drops Jan 15',
    ]);
  });

  it('shows whether each Series is Live or Coming soon, with its Drop date', async () => {
    await renderApp({ api: playbookCatalogue(), initialUrl: '/discover' });

    const live = await screen.findByRole('link', { name: /^Miss Malfoid/ });
    expect(within(live).getByText('Live')).toBeOnTheScreen();
    expect(within(live).getByText('Harry Potter')).toBeOnTheScreen();
    expect(within(live).getByText('Enemies to lovers')).toBeOnTheScreen();

    const comingSoon = screen.getByRole('link', { name: /^Family Business/ });
    expect(within(comingSoon).getByText('Coming soon · Jan 15')).toBeOnTheScreen();
  });

  it('opens the Series page when a card is tapped', async () => {
    const user = userEvent.setup();
    await renderApp({ api: playbookCatalogue(), initialUrl: '/discover' });

    await user.press(await screen.findByRole('link', { name: /^Miss Malfoid/ }));

    expect(await screen.findByRole('heading', { name: 'Miss Malfoid' })).toBeOnTheScreen();
    expect(screen).toHavePathname('/series/miss-malfoid');
  });

  it('says so when nothing has been published yet', async () => {
    await renderApp({ api: createFakeApi(), initialUrl: '/discover' });

    expect(await screen.findByText('New stories are on their way.')).toBeOnTheScreen();
  });

  it('offers to try again when Discover cannot load', async () => {
    const api = playbookCatalogue();
    api.getDiscover.mockRejectedValueOnce(new TypeError('Network request failed'));
    const user = userEvent.setup();
    await renderApp({ api, initialUrl: '/discover' });

    expect(await screen.findByText("Can't load Discover")).toBeOnTheScreen();
    await user.press(screen.getByRole('button', { name: 'Try again' }));

    expect(await screen.findByRole('link', { name: /^Miss Malfoid/ })).toBeOnTheScreen();
  });
});

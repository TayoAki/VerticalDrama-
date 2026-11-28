import { screen, waitFor } from '@testing-library/react-native';

import type { OpenedNotification } from '@/boundaries/push';

import { createFakeLinks } from './fake-links';
import { createFakePush, FAKE_PUSH_TOKEN } from './fake-push';
import { aFeedItem, aSeriesCard, aSeriesDetail, createFakeApi } from './fakes';
import { renderApp } from './render';

const familyBusiness = aSeriesDetail({
  id: 3,
  slug: 'family-business',
  title: 'Family Business',
  status: 'coming_soon',
  episode_count: 0,
});

/** Miss Malfoid's free Episodes 1–3 in the feed (ids 101–103), and a Coming soon Series to open. */
function catalogue() {
  return createFakeApi({
    feed: [1, 2, 3].map((number) =>
      aFeedItem({ episode: { number, title: `Episode ${number}` }, series: { id: 1, slug: 'miss-malfoid', title: 'Miss Malfoid' } }),
    ),
    discover: [{ trope: 'found_family', label: 'Found family', series: [aSeriesCard({ ...familyBusiness })] }],
    series: [{ series: familyBusiness, episodes: [] }],
  });
}

const seriesIsLive: OpenedNotification = { id: 'live-1', data: { series_slug: 'family-business' } };
const endingDropped: OpenedNotification = { id: 'ending-1', data: { episode_id: 103 } };

/** For You is showing Episode 3, and there is still only one For You. */
async function expectForYouAtEpisodeThree() {
  expect(await screen.findByText('EP 3 of 20')).toBeOnTheScreen();
  expect(screen.getAllByLabelText('For You feed', { includeHiddenElements: true })).toHaveLength(1);
}

describe('Push notifications', () => {
  it('registers the device at launch once notifications are on', async () => {
    const api = catalogue();
    await renderApp({ api, push: createFakePush({ permission: 'granted' }) });

    await waitFor(() =>
      expect(api.registerPushToken).toHaveBeenCalledWith(expect.any(String), { token: FAKE_PUSH_TOKEN, platform: 'ios' }),
    );
  });

  it('registers nothing at launch before the Viewer turned notifications on', async () => {
    const api = catalogue();
    const push = createFakePush();
    await renderApp({ api, push });

    expect(await screen.findByText('EP 1 of 20')).toBeOnTheScreen();
    await waitFor(() => expect(push.getPermission).toHaveBeenCalled());
    expect(api.registerPushToken).not.toHaveBeenCalled();
    expect(push.requestPermission).not.toHaveBeenCalled();
  });

  it('opens the Series page when a tap on “is Live” launches the app', async () => {
    await renderApp({ api: catalogue(), push: createFakePush({ launchNotification: seriesIsLive }) });

    expect(await screen.findByRole('heading', { name: 'Family Business' })).toBeOnTheScreen();
    expect(screen).toHavePathname('/series/family-business');
  });

  it('opens For You at the Episode when a tap on “Your ending dropped” launches the app', async () => {
    const api = catalogue();
    await renderApp({ api, push: createFakePush({ launchNotification: endingDropped }) });

    await expectForYouAtEpisodeThree();
    expect(api.getFeed).toHaveBeenLastCalledWith(expect.any(String), { from_episode: 103 });
  });

  it('opens the notification rather than Meta’s deferred link on a first launch from a tap', async () => {
    const links = createFakeLinks({ deferredLink: 'https://headcanon.test/s/miss-malfoid/e/2' });
    await renderApp({ api: catalogue(), links, push: createFakePush({ launchNotification: endingDropped }) });

    await expectForYouAtEpisodeThree();
    expect(links.getDeferredLink).not.toHaveBeenCalled();
  });

  it('opens For You at the Episode on a tap while the app runs, from Discover or a Series page', async () => {
    const push = createFakePush();
    await renderApp({ api: catalogue(), push, initialUrl: '/discover' });
    expect(await screen.findByRole('link', { name: /^Family Business/ })).toBeOnTheScreen();

    await push.tap(endingDropped);
    await expectForYouAtEpisodeThree();

    await push.tap(seriesIsLive);
    expect(await screen.findByRole('heading', { name: 'Family Business' })).toBeOnTheScreen();

    await push.tap({ id: 'ending-2', data: { episode_id: 102 } });
    expect(await screen.findByText('EP 2 of 20')).toBeOnTheScreen();
    expect(screen.getAllByLabelText('For You feed', { includeHiddenElements: true })).toHaveLength(1);
    expect(screen.queryByRole('heading', { name: 'Family Business' })).not.toBeOnTheScreen();
  });

  it('opens a notification once, even when the OS reports its tap twice', async () => {
    const api = catalogue();
    const push = createFakePush({ launchNotification: seriesIsLive });
    await renderApp({ api, push });
    expect(await screen.findByRole('heading', { name: 'Family Business' })).toBeOnTheScreen();

    await push.tap(seriesIsLive);

    expect(api.getSeries).toHaveBeenCalledTimes(1);
  });
});

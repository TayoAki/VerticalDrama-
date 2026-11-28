import { screen, userEvent, waitFor } from '@testing-library/react-native';
import { Dimensions } from 'react-native';

import type { EpisodeAccess, EpisodeSummary, FeedItem } from '@/api/types';
import { createMemoryStorage, type Storage } from '@/boundaries/storage';

import { createFakeAppleSignIn, type FakeAppleSignIn } from './fake-apple-sign-in';
import { createFakePlayer } from './fake-player';
import { createFakePurchases, createFakeRevenueCat } from './fake-purchases';
import { aFeedItem, anEpisode, aSeriesCard, aSeriesDetail, createFakeApi } from './fakes';
import { renderApp } from './render';

const POSTER = 'https://headcanon.test/storage/posters/miss-malfoid.jpg';

const MISS_MALFOID = {
  id: 1,
  slug: 'miss-malfoid',
  title: 'Miss Malfoid',
  world: 'Harry Potter',
  trope_label: 'Enemies to lovers',
  episode_count: 20,
  free_episode_count: 7,
  poster_url: POSTER,
};

/** Miss Malfoid's Episodes 1–20: 1–7 free, 8–20 locked (ids are 100 + number). */
const EPISODES: EpisodeSummary[] = Array.from({ length: 20 }, (_, index) =>
  anEpisode({
    id: 101 + index,
    number: index + 1,
    title: `Episode ${index + 1}`,
    access: (index + 1 <= 7 ? 'granted' : 'locked') as EpisodeAccess,
  }),
);

function feedOf(numbers: number[]): FeedItem[] {
  return numbers.map((number) => aFeedItem({ episode: EPISODES[number - 1], series: MISS_MALFOID }));
}

/** The backend and RevenueCat for a Viewer without Plus, with the For You feed at `numbers`. */
function missMalfoid(numbers: number[]) {
  const revenueCat = createFakeRevenueCat();
  const api = createFakeApi({
    feed: feedOf(numbers),
    discover: [{ trope: 'enemies_to_lovers', label: 'Enemies to lovers', series: [aSeriesCard(MISS_MALFOID)] }],
    series: [{ series: aSeriesDetail(MISS_MALFOID), episodes: EPISODES }],
    revenueCat,
  });
  return { api, revenueCat };
}

type User = ReturnType<typeof userEvent.setup>;

const PAGE = Dimensions.get('window').height;

async function swipeToPage(user: User, page: number) {
  await user.scrollTo(screen.getByLabelText('For You feed'), {
    y: page * PAGE - PAGE / 2,
    momentumY: page * PAGE,
    layoutMeasurement: { width: 390, height: PAGE },
    contentSize: { width: 390, height: PAGE * 20 },
  });
}

/**
 * The device's storage once Sign in with Apple has been offered after a
 * purchase, for tests where that offer isn't the point.
 */
const signInOffered = () => createMemoryStorage({ sign_in_offered: 'true' });

/**
 * Plays episode 7 and swipes into episode 8, the Paywall point. Sign in with
 * Apple was already offered after a purchase unless `storage` says otherwise.
 */
async function reachThePaywallPoint(
  options: { priceString?: string; storage?: Storage; appleSignIn?: FakeAppleSignIn; signedIn?: boolean } = {},
) {
  const { api, revenueCat } = missMalfoid([7, 8, 9]);
  const purchases = createFakePurchases({ revenueCat, priceString: options.priceString });
  const player = createFakePlayer();
  const user = userEvent.setup();
  if (options.signedIn) {
    const refresh = api.refreshPlus.getMockImplementation()!;
    api.refreshPlus.mockImplementation(async (token) => {
      const { viewer } = await refresh(token);
      return { viewer: { ...viewer, signed_in: true } };
    });
  }
  await renderApp({
    api,
    purchases,
    player,
    storage: options.storage ?? signInOffered(),
    ...(options.appleSignIn ? { appleSignIn: options.appleSignIn } : {}),
  });
  await waitFor(() => expect(player.isPlaying()).toBe(true));

  await swipeToPage(user, 1);
  await screen.findByRole('heading', { name: 'EP 8 · The cliffhanger' });

  return { api, purchases, player, user };
}

describe('the paywall', () => {
  it('opens over the blurred poster when the Viewer swipes into episode 8, and says what Plus unlocks', async () => {
    const { player } = await reachThePaywallPoint();

    expect(screen).toHavePathname('/paywall');
    expect(screen).toHaveSearchParams({ series_id: '1', episode_number: '8' });
    expect(player.isPlaying()).toBe(false);
    expect(screen.getByRole('img', { name: 'Miss Malfoid poster' })).toHaveProp('source', { uri: POSTER });
    expect(screen.getByText('Unlock the rest of Miss Malfoid.')).toBeOnTheScreen();
    expect(screen.getByText('13 more episodes, and you vote on what happens in every one.')).toBeOnTheScreen();
    expect(screen.getByText('Headcanon Plus')).toBeOnTheScreen();
    expect(await screen.findByText('$8.99 / week')).toBeOnTheScreen();
    expect(screen.getByText('Every episode · Anime + Real · Fan votes')).toBeOnTheScreen();
    expect(screen.getByText('All 20 episodes, no coins')).toBeOnTheScreen();
    expect(screen.getByText('One price up front, no auto-unlock')).toBeOnTheScreen();
    expect(screen.getByText('Switch Anime and Real anytime')).toBeOnTheScreen();
    expect(screen.getByRole('button', { name: 'Unlock for $8.99 / week' })).toBeOnTheScreen();
    expect(screen.getByText('Cancel anytime · No coins')).toBeOnTheScreen();
    expect(screen.getByRole('button', { name: 'Restore' })).toBeOnTheScreen();
    expect(screen.getByRole('link', { name: 'Terms' })).toBeOnTheScreen();
    expect(screen.getByRole('link', { name: 'Privacy' })).toBeOnTheScreen();
  });

  it('opens over the Locked episode’s blurred frame when the backend has one', async () => {
    const frame = 'https://bunny.test/episode-108/thumbnail.jpg?token=HS256-abc&expires=1796148000';
    const episodes = EPISODES.map((episode) => (episode.number === 8 ? { ...episode, frame_url: frame } : episode));
    const api = createFakeApi({
      discover: [{ trope: 'enemies_to_lovers', label: 'Enemies to lovers', series: [aSeriesCard(MISS_MALFOID)] }],
      series: [{ series: aSeriesDetail(MISS_MALFOID), episodes }],
    });
    await renderApp({ api, initialUrl: '/paywall?series_id=1&episode_number=8' });

    expect(await screen.findByRole('img', { name: 'EP 8 frame' })).toHaveProp('source', { uri: frame });
    expect(screen.queryByRole('img', { name: 'Miss Malfoid poster' })).not.toBeOnTheScreen();
  });

  it('shows the store’s localised price', async () => {
    await reachThePaywallPoint({ priceString: '£7.99' });

    expect(await screen.findByRole('button', { name: 'Unlock for £7.99 / week' })).toBeOnTheScreen();
    expect(screen.getByText('£7.99 / week')).toBeOnTheScreen();
  });

  it('plays episode 8 as soon as the purchase succeeds', async () => {
    const { api, purchases, player, user } = await reachThePaywallPoint();

    await user.press(await screen.findByRole('button', { name: 'Unlock for $8.99 / week' }));

    expect(await screen.findByText('EP 8 of 20')).toBeOnTheScreen();
    expect(screen).toHavePathname('/');
    await waitFor(() =>
      expect(player.source).toEqual({ url: 'https://bunny.test/episode-108/playlist.m3u8', startAtSeconds: 0 }),
    );
    await waitFor(() => expect(player.isPlaying()).toBe(true));
    expect(api.refreshPlus).toHaveBeenCalledTimes(1);
    // The Series that sold Plus is recorded before the store sheet opens.
    expect(purchases.attributes).toEqual({ paywall_series: '1' });
    expect(purchases.setPaywallSeries.mock.invocationCallOrder[0]).toBeLessThan(
      purchases.purchase.mock.invocationCallOrder[0]!,
    );
    expect(screen.getAllByLabelText('For You feed', { includeHiddenElements: true })).toHaveLength(1);
  });

  it('offers Sign in with Apple once after the purchase, over episode 8, and Not now plays on', async () => {
    const storage = createMemoryStorage();
    const { player, user } = await reachThePaywallPoint({ storage });

    await user.press(await screen.findByRole('button', { name: 'Unlock for $8.99 / week' }));

    expect(await screen.findByRole('heading', { name: 'Keep Headcanon on every phone' })).toBeOnTheScreen();
    expect(screen).toHavePathname('/sign-in');
    expect(screen.getByRole('button', { name: 'Sign in with Apple' })).toBeOnTheScreen();
    await user.press(screen.getByRole('button', { name: 'Not now' }));

    expect(await screen.findByText('EP 8 of 20')).toBeOnTheScreen();
    await waitFor(() => expect(player.isPlaying()).toBe(true));
    expect(await storage.getItem('sign_in_offered')).toBe('true');
  });

  it('doesn’t offer Sign in with Apple after a purchase once it has been offered', async () => {
    const { user } = await reachThePaywallPoint({ storage: createMemoryStorage({ sign_in_offered: 'true' }) });

    await user.press(await screen.findByRole('button', { name: 'Unlock for $8.99 / week' }));

    expect(await screen.findByText('EP 8 of 20')).toBeOnTheScreen();
    expect(screen).toHavePathname('/');
    expect(screen.queryByRole('heading', { name: 'Keep Headcanon on every phone' })).not.toBeOnTheScreen();
  });

  it.each([
    ['a phone without Sign in with Apple, such as an Android phone', { appleSignIn: createFakeAppleSignIn({ available: false }) }],
    ['a Viewer already signed in', { signedIn: true }],
  ] as const)('doesn’t offer Sign in with Apple after a purchase on %s', async (_, options) => {
    const storage = createMemoryStorage();
    const { user } = await reachThePaywallPoint({ storage, ...options });

    await user.press(await screen.findByRole('button', { name: 'Unlock for $8.99 / week' }));

    expect(await screen.findByText('EP 8 of 20')).toBeOnTheScreen();
    expect(screen).toHavePathname('/');
    expect(await storage.getItem('sign_in_offered')).toBeNull();
  });

  it.each([
    ['cancels the store sheet', { status: 'cancelled' }, 'Purchase cancelled. You haven’t been charged.'],
    ['purchase fails', { status: 'failed' }, 'The purchase didn’t go through. Please try again.'],
    [
      'purchase needs approval (Ask to Buy)',
      { status: 'pending' },
      'Your purchase is waiting for approval. Plus unlocks as soon as it’s approved.',
    ],
  ] as const)('stays on the paywall with a message when the Viewer %s', async (_, outcome, message) => {
    const { api, purchases, player, user } = await reachThePaywallPoint();
    purchases.purchase.mockResolvedValueOnce(outcome);

    await user.press(await screen.findByRole('button', { name: 'Unlock for $8.99 / week' }));

    expect(await screen.findByText(message)).toBeOnTheScreen();
    expect(screen).toHavePathname('/paywall');
    expect(screen.getByRole('button', { name: 'Unlock for $8.99 / week' })).toBeEnabled();
    expect(api.refreshPlus).not.toHaveBeenCalled();
    expect(player.isPlaying()).toBe(false);
  });

  it('offers to try again when the purchase went through but Plus didn’t unlock yet', async () => {
    const { api, player, user } = await reachThePaywallPoint();
    api.refreshPlus.mockRejectedValueOnce(new TypeError('Network request failed'));

    await user.press(await screen.findByRole('button', { name: 'Unlock for $8.99 / week' }));

    expect(
      await screen.findByText('You’re subscribed, but Plus didn’t unlock yet. Check your connection and try again.'),
    ).toBeOnTheScreen();
    await user.press(screen.getByRole('button', { name: 'Try again' }));

    expect(await screen.findByText('EP 8 of 20')).toBeOnTheScreen();
    await waitFor(() => expect(player.isPlaying()).toBe(true));
    expect(player.source?.url).toBe('https://bunny.test/episode-108/playlist.m3u8');
  });

  it('goes back to episode 7’s Cliffhanger when the Viewer closes it, with no other offer', async () => {
    const { api, player, user } = await reachThePaywallPoint();

    await user.press(screen.getByRole('button', { name: 'Close' }));

    expect(await screen.findByText('EP 7 of 20')).toBeOnTheScreen();
    expect(screen).toHavePathname('/');
    await waitFor(() =>
      expect(player.source).toEqual({ url: 'https://bunny.test/episode-107/playlist.m3u8', startAtSeconds: 55 }),
    );
    // Paused on the Cliffhanger frame, to decide in peace.
    expect(player.isPlaying()).toBe(false);
    expect(screen.getByRole('button', { name: 'Play' })).toBeOnTheScreen();
    expect(screen.queryByRole('heading', { name: /cliffhanger/ })).not.toBeOnTheScreen();
    expect(api.refreshPlus).not.toHaveBeenCalled();
    // Coming back to an Episode the Viewer finished doesn't mark it unfinished.
    expect(api.saveProgress).not.toHaveBeenCalledWith(expect.any(String), 107, expect.objectContaining({ completed: false }));

    await user.press(screen.getByRole('button', { name: 'Play' }));

    expect(player.isPlaying()).toBe(true);
  });

  it('restores Plus bought on another phone, then plays episode 8', async () => {
    const { api, revenueCat } = missMalfoid([7, 8, 9]);
    const purchases = createFakePurchases({
      revenueCat,
      ownedPlus: { expires_at: '2026-12-08T12:00:00.000000Z', will_renew: true },
    });
    const player = createFakePlayer();
    const user = userEvent.setup();
    await renderApp({ api, purchases, player, initialUrl: '/paywall?series_id=1&episode_number=8' });

    await user.press(await screen.findByRole('button', { name: 'Restore' }));

    expect(await screen.findByText('Plus is restored. Every episode is unlocked.')).toBeOnTheScreen();
    await user.press(screen.getByRole('button', { name: 'Watch EP 8' }));

    expect(await screen.findByText('EP 8 of 20')).toBeOnTheScreen();
    await waitFor(() => expect(player.isPlaying()).toBe(true));
    expect(player.source?.url).toBe('https://bunny.test/episode-108/playlist.m3u8');
  });

  it.each([
    ['finds no Plus on the store account', { status: 'restored', hasPlus: false }, 'No Headcanon Plus subscription was found for this App Store account.'],
    ['can’t reach the store', { status: 'failed' }, 'Couldn’t restore purchases. Check your connection and try again.'],
  ] as const)('says so when restoring %s', async (_, outcome, message) => {
    const { api, purchases, user } = await reachThePaywallPoint();
    purchases.restore.mockResolvedValueOnce(outcome);

    await user.press(screen.getByRole('button', { name: 'Restore' }));

    expect(await screen.findByText(message)).toBeOnTheScreen();
    expect(screen.getByRole('button', { name: 'Unlock for $8.99 / week' })).toBeOnTheScreen();
    expect(api.refreshPlus).not.toHaveBeenCalled();
  });

  it('shows the message for whatever the Viewer tried last', async () => {
    const { purchases, user } = await reachThePaywallPoint();
    purchases.restore.mockResolvedValueOnce({ status: 'restored', hasPlus: false });
    purchases.purchase.mockResolvedValueOnce({ status: 'cancelled' });
    await user.press(screen.getByRole('button', { name: 'Restore' }));
    await screen.findByText('No Headcanon Plus subscription was found for this App Store account.');

    await user.press(screen.getByRole('button', { name: 'Unlock for $8.99 / week' }));

    expect(await screen.findByText('Purchase cancelled. You haven’t been charged.')).toBeOnTheScreen();
    expect(
      screen.queryByText('No Headcanon Plus subscription was found for this App Store account.'),
    ).not.toBeOnTheScreen();
  });

  it('says Plus isn’t available when the store has nothing to sell', async () => {
    const { api, revenueCat } = missMalfoid([7, 8]);
    const purchases = createFakePurchases({ revenueCat });
    purchases.getPlusPackage.mockResolvedValue(null);
    await renderApp({ api, purchases, initialUrl: '/paywall?series_id=1&episode_number=8' });

    expect(await screen.findByText('Headcanon Plus isn’t available right now.')).toBeOnTheScreen();
    expect(screen.queryByRole('button', { name: /^Unlock for/ })).not.toBeOnTheScreen();
  });

  it('opens from a Locked episode on the Series page, and buying plays it in For You', async () => {
    const { api, revenueCat } = missMalfoid(EPISODES.map((episode) => episode.number));
    const purchases = createFakePurchases({ revenueCat });
    const player = createFakePlayer();
    const user = userEvent.setup();
    await renderApp({ api, purchases, player, storage: signInOffered(), initialUrl: '/series/miss-malfoid' });

    await user.press(await screen.findByRole('button', { name: 'EP 10 · Episode 10 · Locked' }));
    // Past the Paywall point, the heading names the Episode rather than the cliffhanger.
    expect(await screen.findByRole('heading', { name: 'EP 10 · Episode 10' })).toBeOnTheScreen();
    expect(screen.getByText('11 more episodes, and you vote on what happens in every one.')).toBeOnTheScreen();

    await user.press(await screen.findByRole('button', { name: 'Unlock for $8.99 / week' }));

    await waitFor(() => expect(player.source?.url).toBe('https://bunny.test/episode-110/playlist.m3u8'));
    expect(await screen.findByText('EP 10 of 20')).toBeOnTheScreen();
    expect(screen.getAllByLabelText('For You feed', { includeHiddenElements: true })).toHaveLength(1);
  });

  it('tells RevenueCat who the Viewer is as soon as the app knows', async () => {
    const purchases = createFakePurchases();
    await renderApp({ purchases });

    await waitFor(() => expect(purchases.configure).toHaveBeenCalledWith('viewer-1'));
  });
});

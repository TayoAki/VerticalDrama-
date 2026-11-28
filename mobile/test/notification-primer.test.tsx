import { screen, userEvent, waitFor } from '@testing-library/react-native';

import { createMemoryStorage } from '@/boundaries/storage';

import { createFakePlayer } from './fake-player';
import { createFakePush, FAKE_PUSH_TOKEN } from './fake-push';
import { aFeedItem, aSeriesDetail, aVote, createFakeApi } from './fakes';
import { renderApp } from './render';

const familyBusiness = aSeriesDetail({
  id: 3,
  slug: 'family-business',
  title: 'Family Business',
  status: 'coming_soon',
  drops_at: '2027-01-15T12:00:00.000000Z',
  episode_count: 0,
});
const theDuelist = aSeriesDetail({ id: 2, slug: 'the-duelist', title: 'The Duelist', status: 'coming_soon', episode_count: 0 });

function comingSoonCatalogue() {
  return createFakeApi({
    series: [
      { series: familyBusiness, episodes: [] },
      { series: theDuelist, episodes: [] },
    ],
  });
}

const PRIMER = 'Get told when it’s Live';

describe('Notification primer', () => {
  it('explains notifications after the Viewer’s first Reminder, before the system prompt, then registers the device', async () => {
    const api = comingSoonCatalogue();
    const push = createFakePush();
    const user = userEvent.setup();
    await renderApp({ api, push, initialUrl: '/series/family-business' });

    await user.press(await screen.findByRole('button', { name: 'Remind me' }));

    expect(await screen.findByRole('heading', { name: PRIMER })).toBeOnTheScreen();
    // The notification they'll actually get.
    expect(screen.getByText('Family Business is Live')).toBeOnTheScreen();
    expect(push.requestPermission).not.toHaveBeenCalled();

    await user.press(screen.getByRole('button', { name: 'Turn on notifications' }));

    expect(push.requestPermission).toHaveBeenCalledTimes(1);
    await waitFor(() =>
      expect(api.registerPushToken).toHaveBeenCalledWith(expect.any(String), { token: FAKE_PUSH_TOKEN, platform: 'ios' }),
    );
    await waitFor(() => expect(screen.queryByRole('heading', { name: PRIMER })).not.toBeOnTheScreen());
    expect(screen.getByRole('button', { name: 'Reminder set' })).toBeOnTheScreen();
  });

  it('leaves the system prompt unused after Not now, and doesn’t ask again, even after a relaunch', async () => {
    const api = comingSoonCatalogue();
    const storage = createMemoryStorage();
    const push = createFakePush();
    const user = userEvent.setup();
    await renderApp({ api, storage, push, initialUrl: '/series/family-business' });
    await user.press(await screen.findByRole('button', { name: 'Remind me' }));

    await user.press(await screen.findByRole('button', { name: 'Not now' }));

    await waitFor(() => expect(screen.queryByRole('heading', { name: PRIMER })).not.toBeOnTheScreen());
    expect(push.requestPermission).not.toHaveBeenCalled();
    expect(api.registerPushToken).not.toHaveBeenCalled();

    await screen.unmount();
    await renderApp({ api, storage, push, initialUrl: '/series/the-duelist' });
    await user.press(await screen.findByRole('button', { name: 'Remind me' }));

    expect(await screen.findByRole('button', { name: 'Reminder set' })).toBeOnTheScreen();
    expect(screen.queryByRole('heading', { name: PRIMER })).not.toBeOnTheScreen();
    expect(push.requestPermission).not.toHaveBeenCalled();
  });

  it('explains notifications after the Viewer’s first Ballot, and the Episode plays on after Not now', async () => {
    const feed = [1, 2].map((number) =>
      aFeedItem({ episode: { number }, series: { id: 1, title: 'Miss Malfoid' }, has_vote: true }),
    );
    const api = createFakeApi({ feed, votes: { 101: aVote({ id: 7 }) } });
    const player = createFakePlayer();
    const push = createFakePush();
    const user = userEvent.setup();
    await renderApp({ api, player, push });
    await waitFor(() => expect(player.isPlaying()).toBe(true));
    await player.emitTimeUpdate(55);

    await user.press(await screen.findByRole('button', { name: 'She shrinks his ego. Literally.' }));

    expect(await screen.findByRole('heading', { name: 'Get told when your ending drops' })).toBeOnTheScreen();
    expect(screen.getByText('Your ending dropped')).toBeOnTheScreen();
    expect(push.requestPermission).not.toHaveBeenCalled();

    await user.press(screen.getByRole('button', { name: 'Not now' }));

    await waitFor(() => expect(player.isPlaying()).toBe(true));
    expect(push.requestPermission).not.toHaveBeenCalled();
  });

  it('asks nothing when notifications are already on, and just registers the device', async () => {
    const api = comingSoonCatalogue();
    const push = createFakePush({ permission: 'granted' });
    const user = userEvent.setup();
    await renderApp({ api, push, initialUrl: '/series/family-business' });
    api.registerPushToken.mockClear();

    await user.press(await screen.findByRole('button', { name: 'Remind me' }));

    await waitFor(() =>
      expect(api.registerPushToken).toHaveBeenCalledWith(expect.any(String), { token: FAKE_PUSH_TOKEN, platform: 'ios' }),
    );
    expect(screen.queryByRole('heading', { name: PRIMER })).not.toBeOnTheScreen();
    expect(push.requestPermission).not.toHaveBeenCalled();
  });

  it('asks nothing once the Viewer turned notifications off in the system Settings', async () => {
    const push = createFakePush({ permission: 'denied' });
    const user = userEvent.setup();
    await renderApp({ api: comingSoonCatalogue(), push, initialUrl: '/series/family-business' });

    await user.press(await screen.findByRole('button', { name: 'Remind me' }));

    expect(await screen.findByRole('button', { name: 'Reminder set' })).toBeOnTheScreen();
    await waitFor(() => expect(push.getPermission).toHaveBeenCalled());
    expect(screen.queryByRole('heading', { name: PRIMER })).not.toBeOnTheScreen();
    expect(push.requestPermission).not.toHaveBeenCalled();
  });
});

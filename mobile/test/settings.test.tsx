import { screen, userEvent, waitFor } from '@testing-library/react-native';
import { Linking } from 'react-native';

import { ApiError } from '@/api/client';

import { createFakePurchases, createFakeRevenueCat, type FakePlus } from './fake-purchases';
import { createFakePush, FAKE_PUSH_TOKEN } from './fake-push';
import { createFakeApi } from './fakes';
import { renderApp } from './render';

/** The app's first Viewer (`viewer-1`), with the Plus RevenueCat records for them, if any. */
function viewerWith(plus: FakePlus | null, { ownedPlus = null }: { ownedPlus?: FakePlus | null } = {}) {
  const revenueCat = createFakeRevenueCat(plus ? { 'viewer-1': plus } : {});
  return {
    api: createFakeApi({ revenueCat }),
    purchases: createFakePurchases({ revenueCat, ownedPlus }),
  };
}

const RENEWING: FakePlus = { expires_at: '2026-12-08T12:00:00.000000Z', will_renew: true };

describe('Settings', () => {
  let openURL: jest.SpyInstance;

  beforeEach(() => {
    openURL = jest.spyOn(Linking, 'openURL').mockResolvedValue(undefined);
  });

  afterEach(() => {
    openURL.mockRestore();
  });

  it('opens from Discover with the subscription and Restore purchases', async () => {
    const user = userEvent.setup();
    await renderApp({ ...viewerWith(null), initialUrl: '/discover' });

    await user.press(await screen.findByRole('button', { name: 'Settings' }));

    expect(screen).toHavePathname('/settings');
    expect(await screen.findByRole('button', { name: 'Subscription, Not subscribed' })).toBeOnTheScreen();
    expect(screen.getByRole('button', { name: 'Restore purchases' })).toBeOnTheScreen();
  });

  it('shows a renewing subscription with its price, renewal date and a way to manage it', async () => {
    const user = userEvent.setup();
    await renderApp({ ...viewerWith(RENEWING), initialUrl: '/settings' });

    await user.press(await screen.findByRole('button', { name: 'Subscription, Headcanon Plus' }));

    expect(await screen.findByText('Renews on December 8, 2026')).toBeOnTheScreen();
    expect(screen.getByText('Headcanon Plus')).toBeOnTheScreen();
    expect(await screen.findByText('$8.99 / week')).toBeOnTheScreen();
    expect(screen.getByText('Billed through the App Store')).toBeOnTheScreen();

    await user.press(screen.getByRole('button', { name: 'Manage subscription' }));

    expect(openURL).toHaveBeenCalledWith('https://apps.apple.com/account/subscriptions');
  });

  it('shows when a cancelled subscription ends, with a way to restart it', async () => {
    const { api, purchases } = viewerWith({ ...RENEWING, will_renew: false });
    purchases.getManagementUrl.mockResolvedValueOnce(null);
    const user = userEvent.setup();
    await renderApp({ api, purchases, initialUrl: '/settings/subscription' });

    expect(await screen.findByText('Access until December 8, 2026')).toBeOnTheScreen();
    expect(screen.queryByText(/^Renews on/)).not.toBeOnTheScreen();

    await user.press(screen.getByRole('button', { name: 'Restart' }));

    // RevenueCat has no management URL for a subscription it can't see, so the store's own page opens.
    expect(openURL).toHaveBeenCalledWith('https://apps.apple.com/account/subscriptions');
  });

  it('says when Plus ended', async () => {
    await renderApp({
      ...viewerWith({ expires_at: '2026-11-20T12:00:00.000000Z', will_renew: false, active: false }),
      initialUrl: '/settings/subscription',
    });

    expect(await screen.findByText('Your Plus ended on November 20, 2026.')).toBeOnTheScreen();
    expect(screen.queryByRole('button', { name: 'Manage subscription' })).not.toBeOnTheScreen();
  });

  it('says so when the Viewer has never had Plus', async () => {
    await renderApp({ ...viewerWith(null), initialUrl: '/settings/subscription' });

    expect(await screen.findByText('You don’t have Headcanon Plus.')).toBeOnTheScreen();
  });

  it('restores Plus bought on another phone', async () => {
    const user = userEvent.setup();
    await renderApp({ ...viewerWith(null, { ownedPlus: RENEWING }), initialUrl: '/settings' });

    await user.press(await screen.findByRole('button', { name: 'Restore purchases' }));

    expect(await screen.findByText('Plus is restored. Every episode is unlocked.')).toBeOnTheScreen();
    expect(screen.getByRole('button', { name: 'Subscription, Headcanon Plus' })).toBeOnTheScreen();
  });

  it.each([
    ['finds nothing', { status: 'restored', hasPlus: false }, 'No Headcanon Plus subscription was found for this App Store account.'],
    ['fails', { status: 'failed' }, 'Couldn’t restore purchases. Check your connection and try again.'],
  ] as const)('says so when Restore purchases %s', async (_, outcome, message) => {
    const { api, purchases } = viewerWith(null);
    purchases.restore.mockResolvedValueOnce(outcome);
    const user = userEvent.setup();
    await renderApp({ api, purchases, initialUrl: '/settings' });

    await user.press(await screen.findByRole('button', { name: 'Restore purchases' }));

    expect(await screen.findByText(message)).toBeOnTheScreen();
    await waitFor(() => expect(screen.getByRole('button', { name: 'Subscription, Not subscribed' })).toBeOnTheScreen());
  });

  it.each(['granted', 'denied'] as const)(
    'opens the phone’s settings for notifications once the Viewer has answered the prompt (%s)',
    async (permission) => {
      const openSettings = jest.spyOn(Linking, 'openSettings').mockResolvedValue(undefined);
      const push = createFakePush({ permission });
      const user = userEvent.setup();
      await renderApp({ push, initialUrl: '/settings' });

      await user.press(
        await screen.findByRole('button', { name: `Notifications, ${permission === 'granted' ? 'On' : 'Off'}` }),
      );

      expect(openSettings).toHaveBeenCalled();
      expect(push.requestPermission).not.toHaveBeenCalled();
      openSettings.mockRestore();
    },
  );

  it('asks for notifications from Settings while the system prompt is still unused', async () => {
    const push = createFakePush({ permission: 'undetermined', answer: 'granted' });
    const user = userEvent.setup();
    const { api } = viewerWith(null);
    await renderApp({ api, push, initialUrl: '/settings' });

    await user.press(await screen.findByRole('button', { name: 'Notifications, Off' }));

    expect(await screen.findByRole('button', { name: 'Notifications, On' })).toBeOnTheScreen();
    expect(api.registerPushToken).toHaveBeenCalledWith(expect.any(String), { token: FAKE_PUSH_TOKEN, platform: 'ios' });
  });

  it('saves the default Cut to the Viewer', async () => {
    const user = userEvent.setup();
    const { api } = viewerWith(null);
    await renderApp({ api, initialUrl: '/settings' });
    expect(await screen.findByRole('radio', { name: 'Anime' })).toBeChecked();

    await user.press(screen.getByRole('radio', { name: 'Real' }));

    await waitFor(() => expect(screen.getByRole('radio', { name: 'Real' })).toBeChecked());
    expect(screen.getByRole('radio', { name: 'Anime' })).not.toBeChecked();
    expect(api.updateMe).toHaveBeenCalledWith(expect.any(String), { preferred_cut: 'real' });
  });

  it('puts the default Cut back, saying so, when it can’t be saved', async () => {
    const { api } = viewerWith(null);
    api.updateMe.mockRejectedValueOnce(new ApiError(500, {}));
    const user = userEvent.setup();
    await renderApp({ api, initialUrl: '/settings' });

    await user.press(await screen.findByRole('radio', { name: 'Real' }));

    expect(await screen.findByText('Couldn’t save your default Cut. Check your connection and try again.')).toBeOnTheScreen();
    expect(screen.getByRole('radio', { name: 'Anime' })).toBeChecked();
  });

  it.each([
    ['Help', '/support'],
    ['Terms of Use', '/terms'],
    ['Privacy Policy', '/privacy'],
  ])('opens %s on the web', async (row, path) => {
    const user = userEvent.setup();
    await renderApp({ initialUrl: '/settings' });

    await user.press(await screen.findByRole('button', { name: row }));

    expect(openURL).toHaveBeenCalledWith(expect.stringMatching(new RegExp(`${path}$`)));
  });

  it('shows the fan-fiction notice', async () => {
    const user = userEvent.setup();
    await renderApp({ initialUrl: '/settings' });

    await user.press(await screen.findByRole('button', { name: 'Fan-fiction notice' }));

    expect(screen).toHavePathname('/settings/notice');
    expect(
      screen.getByText(
        'Unofficial fan work. Not affiliated with or endorsed by the rights holders. Made with AI. All characters are 18+.',
      ),
    ).toBeOnTheScreen();
  });
});

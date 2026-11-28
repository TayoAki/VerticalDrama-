import { screen, userEvent, waitFor, within } from '@testing-library/react-native';
import { Linking } from 'react-native';

import { ApiError } from '@/api/client';
import { createMemoryStorage } from '@/boundaries/storage';

import { createFakeAppleSignIn } from './fake-apple-sign-in';
import { createFakePurchases, createFakeRevenueCat, type FakePlus } from './fake-purchases';
import { createFakePush, FAKE_PUSH_TOKEN } from './fake-push';
import { aViewer, createFakeApi } from './fakes';
import { renderApp } from './render';

/*
 * The account in Settings (flows 16, 18 and 19): Sign in with Apple, which can
 * merge this phone into the Viewer the Apple ID already has; signing out; and
 * deleting the account, with the store-subscription warning.
 */

const RENEWING: FakePlus = { expires_at: '2026-12-08T12:00:00.000000Z', will_renew: true };

/** The person's Viewer from their old phone, already linked to the Apple ID `apple-sub-1`. */
const OLD_PHONE = aViewer({ id: 'viewer-9', signed_in: true });

async function signInFromSettings(user: ReturnType<typeof userEvent.setup>) {
  await user.press(await screen.findByRole('button', { name: 'Sign in' }));
  expect(screen).toHavePathname('/sign-in');
  await user.press(await screen.findByRole('button', { name: 'Sign in with Apple' }));
  // Back on Settings, signed in.
  expect(await screen.findByRole('button', { name: 'Sign out' })).toBeOnTheScreen();
}

describe('Sign in with Apple', () => {
  it('links this phone’s Viewer to the Apple ID from Settings', async () => {
    const user = userEvent.setup();
    const { api } = await renderApp({ initialUrl: '/settings' });

    await signInFromSettings(user);

    expect(screen).toHavePathname('/settings');
    expect(api.signInWithApple).toHaveBeenCalledWith(expect.any(String), {
      identity_token: 'apple-identity:apple-sub-1',
      authorization_code: 'apple-authorization-code',
    });
    expect(screen.queryByRole('button', { name: 'Sign in' })).not.toBeOnTheScreen();
    expect(screen.getByRole('button', { name: 'Delete account' })).toBeOnTheScreen();
  });

  it('becomes the Viewer the Apple ID already has, with their Plus, and stays them after a relaunch', async () => {
    const revenueCat = createFakeRevenueCat({ 'viewer-9': RENEWING });
    const api = createFakeApi({ revenueCat, appleAccounts: { 'apple-sub-1': OLD_PHONE } });
    const purchases = createFakePurchases({ revenueCat });
    const storage = createMemoryStorage();
    const user = userEvent.setup();
    const first = await renderApp({ api, purchases, storage, initialUrl: '/settings' });

    await signInFromSettings(user);

    expect(screen.getByRole('button', { name: 'Subscription, Headcanon Plus' })).toBeOnTheScreen();
    // RevenueCat now knows this phone as the merged-into Viewer.
    expect(purchases.configure).toHaveBeenLastCalledWith('viewer-9');

    await first.unmount();
    await renderApp({ api, purchases, storage, initialUrl: '/settings' });

    expect(await screen.findByRole('button', { name: 'Subscription, Headcanon Plus' })).toBeOnTheScreen();
    expect(screen.getByRole('button', { name: 'Sign out' })).toBeOnTheScreen();
  });

  it('moves Plus bought on this phone to the Viewer it merges into', async () => {
    const revenueCat = createFakeRevenueCat();
    const api = createFakeApi({ revenueCat, appleAccounts: { 'apple-sub-1': OLD_PHONE } });
    // The store account on this phone owns a subscription RevenueCat doesn't credit to viewer-9 yet.
    const purchases = createFakePurchases({ revenueCat, ownedPlus: RENEWING });
    const user = userEvent.setup();
    await renderApp({ api, purchases, initialUrl: '/settings' });

    await signInFromSettings(user);

    expect(purchases.syncPurchases).toHaveBeenCalled();
    expect(await screen.findByRole('button', { name: 'Subscription, Headcanon Plus' })).toBeOnTheScreen();
  });

  it('stays on the sheet, saying nothing, when the Viewer closes Apple’s sheet', async () => {
    const appleSignIn = createFakeAppleSignIn();
    appleSignIn.signIn.mockResolvedValueOnce({ status: 'cancelled' });
    const user = userEvent.setup();
    const { api } = await renderApp({ appleSignIn, initialUrl: '/sign-in' });

    await user.press(await screen.findByRole('button', { name: 'Sign in with Apple' }));

    expect(screen).toHavePathname('/sign-in');
    expect(screen.queryByRole('alert')).not.toBeOnTheScreen();
    expect(api.signInWithApple).not.toHaveBeenCalled();
  });

  it.each([
    ['Apple’s sheet fails', { apple: 'failed' }],
    ['the API refuses the token', { api: new ApiError(422, { message: 'No.' }) }],
    ['the API can’t reach Apple', { api: new ApiError(503, { message: 'Down.' }) }],
  ] as const)('says so when %s', async (_, failure) => {
    const appleSignIn = createFakeAppleSignIn();
    const api = createFakeApi();
    if ('apple' in failure) {
      appleSignIn.signIn.mockResolvedValueOnce({ status: 'failed' });
    } else {
      api.signInWithApple.mockRejectedValueOnce(failure.api);
    }
    const user = userEvent.setup();
    await renderApp({ api, appleSignIn, initialUrl: '/sign-in' });

    await user.press(await screen.findByRole('button', { name: 'Sign in with Apple' }));

    expect(await screen.findByRole('alert')).toHaveTextContent('Sign in with Apple didn’t work. Try again.');
    expect(screen).toHavePathname('/sign-in');
  });

  it('closes the sheet with Not now', async () => {
    const user = userEvent.setup();
    await renderApp({ initialUrl: '/settings' });
    await user.press(await screen.findByRole('button', { name: 'Sign in' }));

    await user.press(await screen.findByRole('button', { name: 'Not now' }));

    expect(screen).toHavePathname('/settings');
  });

  it('isn’t offered where Sign in with Apple isn’t, such as on Android', async () => {
    await renderApp({ appleSignIn: createFakeAppleSignIn({ available: false }), initialUrl: '/settings' });

    expect(await screen.findByRole('button', { name: 'Restore purchases' })).toBeOnTheScreen();
    expect(screen.queryByRole('button', { name: 'Sign in' })).not.toBeOnTheScreen();
  });
});

describe('Signing out', () => {
  it('makes this phone a new anonymous Viewer after asking', async () => {
    const api = createFakeApi({ appleAccounts: { 'apple-sub-1': OLD_PHONE } });
    const purchases = createFakePurchases();
    const user = userEvent.setup();
    await renderApp({ api, purchases, initialUrl: '/settings' });
    await signInFromSettings(user);

    await user.press(screen.getByRole('button', { name: 'Sign out' }));
    expect(screen.getByText(/Your Plus, My List and progress stay with your Apple ID/)).toBeOnTheScreen();
    await user.press(screen.getByRole('button', { name: 'Sign out of Headcanon' }));

    expect(await screen.findByRole('button', { name: 'Sign in' })).toBeOnTheScreen();
    expect(api.signOut).toHaveBeenCalled();
    // A new install id, so the old Viewer's install doesn't sign the phone back in.
    const [first, again] = api.registerViewer.mock.calls.map(([body]) => body.install_id);
    expect(again).toBeDefined();
    expect(again).not.toBe(first);
    expect(purchases.configure).toHaveBeenLastCalledWith('viewer-2');
  });

  it.each(['Sign out', 'Delete account'])(
    'gives this phone’s notifications to the new anonymous Viewer after %s',
    async (action) => {
      const api = createFakeApi({ appleAccounts: { 'apple-sub-1': OLD_PHONE } });
      const user = userEvent.setup();
      await renderApp({ api, push: createFakePush({ permission: 'granted' }), initialUrl: '/settings' });
      await signInFromSettings(user);

      if (action === 'Sign out') {
        await user.press(screen.getByRole('button', { name: 'Sign out' }));
        await user.press(screen.getByRole('button', { name: 'Sign out of Headcanon' }));
        await screen.findByRole('button', { name: 'Sign in' });
      } else {
        await user.press(screen.getByRole('button', { name: 'Delete account' }));
        await user.press(await screen.findByRole('button', { name: 'Delete my account' }));
        await screen.findByText('Your account is deleted.');
      }

      // PUT /push-tokens moves the device to whoever registers it last.
      await waitFor(async () => {
        const [bearer, body] = api.registerPushToken.mock.lastCall ?? [];
        expect(body).toEqual({ token: FAKE_PUSH_TOKEN, platform: 'ios' });
        expect((await api.getMe(bearer!)).viewer.id).toBe('viewer-2');
      });
    },
  );

  it('keeps the Viewer signed in when they change their mind', async () => {
    const user = userEvent.setup();
    const { api } = await renderApp({ initialUrl: '/settings' });
    await signInFromSettings(user);

    await user.press(screen.getByRole('button', { name: 'Sign out' }));
    await user.press(screen.getByRole('button', { name: 'Stay signed in' }));

    expect(screen.getByRole('button', { name: 'Sign out' })).toBeOnTheScreen();
    expect(api.signOut).not.toHaveBeenCalled();
  });
});

describe('Deleting the account', () => {
  let openURL: jest.SpyInstance;

  beforeEach(() => {
    openURL = jest.spyOn(Linking, 'openURL').mockResolvedValue(undefined);
  });

  afterEach(() => {
    openURL.mockRestore();
  });

  it('warns that the store subscription carries on, with a way to cancel it', async () => {
    const user = userEvent.setup();
    await renderApp({ initialUrl: '/settings' });
    await signInFromSettings(user);

    await user.press(screen.getByRole('button', { name: 'Delete account' }));

    expect(screen).toHavePathname('/settings/delete');
    expect(
      await screen.findByText(
        'Deleting your account doesn’t cancel Headcanon Plus. If you subscribed, cancel it in the App Store first, or you’ll keep being charged.',
      ),
    ).toBeOnTheScreen();
    await user.press(screen.getByRole('button', { name: 'Manage subscription' }));
    expect(openURL).toHaveBeenCalledWith('https://apps.apple.com/account/subscriptions');
  });

  it('deletes the account and ends signed out, as a new anonymous Viewer', async () => {
    const purchases = createFakePurchases();
    const user = userEvent.setup();
    const { api } = await renderApp({ purchases, initialUrl: '/settings' });
    await signInFromSettings(user);
    await user.press(screen.getByRole('button', { name: 'Delete account' }));

    await user.press(await screen.findByRole('button', { name: 'Delete my account' }));

    expect(await screen.findByText('Your account is deleted.')).toBeOnTheScreen();
    expect(api.deleteMe).toHaveBeenCalled();
    expect(purchases.configure).toHaveBeenLastCalledWith('viewer-2');

    await user.press(screen.getByRole('button', { name: 'Done' }));

    expect(screen).toHavePathname('/settings');
    expect(await screen.findByRole('button', { name: 'Sign in' })).toBeOnTheScreen();
    expect(screen.queryByRole('button', { name: 'Delete account' })).not.toBeOnTheScreen();
  });

  it('says so, and changes nothing, when the account can’t be deleted', async () => {
    const api = createFakeApi();
    const user = userEvent.setup();
    await renderApp({ api, initialUrl: '/settings' });
    await signInFromSettings(user);
    api.deleteMe.mockRejectedValueOnce(new Error('offline'));
    await user.press(screen.getByRole('button', { name: 'Delete account' }));

    await user.press(await screen.findByRole('button', { name: 'Delete my account' }));

    expect(await screen.findByRole('alert')).toHaveTextContent(
      'Couldn’t delete your account. Check your connection and try again.',
    );
    await user.press(screen.getByRole('button', { name: 'Cancel' }));
    await waitFor(() => expect(screen).toHavePathname('/settings'));
    expect(within(screen.getByLabelText('Account')).getByRole('button', { name: 'Sign out' })).toBeOnTheScreen();
  });

  it('isn’t offered before the Viewer signs in', async () => {
    await renderApp({ initialUrl: '/settings' });

    expect(await screen.findByRole('button', { name: 'Sign in' })).toBeOnTheScreen();
    expect(screen.queryByRole('button', { name: 'Delete account' })).not.toBeOnTheScreen();
  });
});

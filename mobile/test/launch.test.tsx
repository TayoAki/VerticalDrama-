import { screen, userEvent, waitFor } from '@testing-library/react-native';

import { createMemoryStorage } from '@/boundaries/storage';

import { createFakeApi } from './fakes';
import { renderApp } from './render';

const UUID = /^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/;

describe('launching the app', () => {
  it('registers an anonymous Viewer on first launch and shows the tabs', async () => {
    const api = createFakeApi();

    await renderApp({ api, storage: createMemoryStorage() });

    expect(await screen.findByRole('button', { name: /For You/ })).toBeOnTheScreen();
    expect(screen.getByRole('button', { name: /Discover/ })).toBeOnTheScreen();
    expect(api.registerViewer).toHaveBeenCalledTimes(1);
    expect(api.registerViewer).toHaveBeenCalledWith({
      install_id: expect.stringMatching(UUID),
      platform: 'ios',
    });
  });

  it('reuses the saved token on later launches instead of registering again', async () => {
    const api = createFakeApi();
    const storage = createMemoryStorage();
    await renderApp({ api, storage });
    await screen.findByRole('button', { name: /For You/ });
    await screen.unmount();

    await renderApp({ api, storage });

    expect(await screen.findByRole('button', { name: /For You/ })).toBeOnTheScreen();
    await waitFor(() => expect(api.getMe).toHaveBeenCalledWith('token-1'));
    expect(api.registerViewer).toHaveBeenCalledTimes(1);
  });

  it('registers the same install again when the API rejects the saved token', async () => {
    const api = createFakeApi();
    const storage = createMemoryStorage({ install_id: 'install-a', viewer_token: 'revoked-token' });

    await renderApp({ api, storage });

    expect(await screen.findByRole('button', { name: /For You/ })).toBeOnTheScreen();
    await waitFor(() => expect(api.getMe).toHaveBeenLastCalledWith('token-1'));
    expect(api.registerViewer).toHaveBeenCalledTimes(1);
    expect(api.registerViewer).toHaveBeenCalledWith({ install_id: 'install-a', platform: 'ios' });

    await screen.unmount();
    await renderApp({ api, storage });

    await waitFor(() => expect(api.getMe).toHaveBeenLastCalledWith('token-1'));
    expect(api.registerViewer).toHaveBeenCalledTimes(1);
  });

  it('still opens the app on a relaunch without a connection', async () => {
    const api = createFakeApi();
    api.getMe.mockRejectedValueOnce(new TypeError('Network request failed'));
    const storage = createMemoryStorage({ install_id: 'install-a', viewer_token: 'saved-token' });

    await renderApp({ api, storage });

    expect(await screen.findByRole('button', { name: /For You/ })).toBeOnTheScreen();
    await waitFor(() => expect(api.getMe).toHaveBeenCalledTimes(1));
    expect(api.registerViewer).not.toHaveBeenCalled();
  });

  it('offers to try again when the first launch cannot reach the API', async () => {
    const api = createFakeApi();
    api.registerViewer.mockRejectedValueOnce(new TypeError('Network request failed'));
    const user = userEvent.setup();

    await renderApp({ api, storage: createMemoryStorage() });

    expect(await screen.findByText("Can't reach Headcanon")).toBeOnTheScreen();
    await user.press(screen.getByRole('button', { name: 'Try again' }));

    expect(await screen.findByRole('button', { name: /For You/ })).toBeOnTheScreen();
    const installIds = api.registerViewer.mock.calls.map(([request]) => request.install_id);
    expect(installIds).toHaveLength(2);
    expect(installIds[1]).toBe(installIds[0]);
  });
});

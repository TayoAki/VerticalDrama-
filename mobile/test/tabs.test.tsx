import { screen, userEvent } from '@testing-library/react-native';

import { aFeedItem, createFakeApi } from './fakes';
import { renderApp } from './render';

describe('the tab bar', () => {
  it('opens on For You and switches to Discover', async () => {
    const user = userEvent.setup();
    await renderApp({ api: createFakeApi({ feed: [aFeedItem({ episode: { number: 1 } })] }) });

    expect(await screen.findByText('EP 1 of 20')).toBeOnTheScreen();

    await user.press(screen.getByRole('button', { name: /Discover/ }));

    expect(await screen.findByRole('heading', { name: 'Discover' })).toBeOnTheScreen();
    expect(screen).toHavePathname('/discover');
  });

  it('opens Discover directly from its URL', async () => {
    await renderApp({ initialUrl: '/discover' });

    expect(await screen.findByRole('heading', { name: 'Discover' })).toBeOnTheScreen();
  });
});

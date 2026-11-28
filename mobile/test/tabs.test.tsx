import { screen, userEvent } from '@testing-library/react-native';

import { renderApp } from './render';

describe('the tab bar', () => {
  it('opens on For You and switches to Discover', async () => {
    const user = userEvent.setup();
    await renderApp();

    expect(await screen.findByRole('heading', { name: 'For You' })).toBeOnTheScreen();

    await user.press(screen.getByRole('button', { name: /Discover/ }));

    expect(await screen.findByRole('heading', { name: 'Discover' })).toBeOnTheScreen();
    expect(screen).toHavePathname('/discover');
  });

  it('opens Discover directly from its URL', async () => {
    await renderApp({ initialUrl: '/discover' });

    expect(await screen.findByRole('heading', { name: 'Discover' })).toBeOnTheScreen();
  });
});

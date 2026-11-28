import { screen, userEvent } from '@testing-library/react-native';

import { ApiError } from '@/api/client';
import type { FeedItem } from '@/api/types';

import { aFeedItem, createFakeApi } from './fakes';
import { renderApp } from './render';

/*
 * Reporting an Episode (flow 20): the rail's "More" (…) opens a sheet with
 * Report episode, then a reason, optional details, and "Thanks for reporting".
 */

function missMalfoid(): FeedItem[] {
  return [3, 4].map((number) =>
    aFeedItem({
      episode: { number, title: number === 3 ? 'The Potion' : `Episode ${number}` },
      series: { id: 1, slug: 'miss-malfoid', title: 'Miss Malfoid', episode_count: 20 },
    }),
  );
}

type User = ReturnType<typeof userEvent.setup>;

async function openReport(user: User) {
  await user.press(await screen.findByRole('button', { name: 'More' }));
  expect(screen).toHavePathname('/more');
  await user.press(await screen.findByRole('button', { name: 'Report episode' }));
}

describe('reporting an Episode', () => {
  it('sends a report with its reason and details, then thanks the Viewer', async () => {
    const api = createFakeApi({ feed: missMalfoid() });
    const user = userEvent.setup();
    await renderApp({ api });

    await openReport(user);
    expect(screen.getByText('Miss Malfoid · EP 3 · The Potion')).toBeOnTheScreen();
    await user.press(screen.getByRole('radio', { name: 'Intellectual property · I own this' }));
    await user.type(screen.getByLabelText('Details (optional)'), 'My AO3 fic, from 2019.');
    await user.press(screen.getByRole('button', { name: 'Send report' }));

    expect(await screen.findByText('Thanks for reporting')).toBeOnTheScreen();
    expect(api.reportEpisode).toHaveBeenCalledWith(expect.any(String), 103, {
      reason: 'intellectual_property',
      details: 'My AO3 fic, from 2019.',
    });

    await user.press(screen.getByRole('button', { name: 'Done' }));
    expect(screen).toHavePathname('/');
  });

  it('offers the spec’s reasons, and sends nothing until one is picked', async () => {
    const api = createFakeApi({ feed: missMalfoid() });
    const user = userEvent.setup();
    await renderApp({ api });

    await openReport(user);

    for (const reason of [
      'Intellectual property · I own this',
      'A character looks under 18',
      'Adult content',
      'I don’t want to see this',
      'Something else',
    ]) {
      expect(screen.getByRole('radio', { name: reason })).not.toBeChecked();
    }
    expect(screen.getByRole('button', { name: 'Send report' })).toBeDisabled();

    await user.press(screen.getByRole('radio', { name: 'Adult content' }));
    await user.press(screen.getByRole('button', { name: 'Send report' }));

    expect(api.reportEpisode).toHaveBeenCalledWith(expect.any(String), 103, { reason: 'adult_content' });
  });

  it('says so, keeping the report, when it can’t be sent', async () => {
    const api = createFakeApi({ feed: missMalfoid() });
    api.reportEpisode.mockRejectedValueOnce(new ApiError(500, {}));
    const user = userEvent.setup();
    await renderApp({ api });
    await openReport(user);
    await user.press(screen.getByRole('radio', { name: 'Something else' }));

    await user.press(screen.getByRole('button', { name: 'Send report' }));

    expect(await screen.findByRole('alert')).toHaveTextContent('Your report didn’t send. Check your connection and try again.');
    expect(screen.getByRole('radio', { name: 'Something else' })).toBeChecked();
    expect(screen.queryByText('Thanks for reporting')).not.toBeOnTheScreen();
  });

  it('closes the sheet without reporting', async () => {
    const api = createFakeApi({ feed: missMalfoid() });
    const user = userEvent.setup();
    await renderApp({ api });

    await user.press(await screen.findByRole('button', { name: 'More' }));
    await user.press(await screen.findByRole('button', { name: 'Close' }));

    expect(screen).toHavePathname('/');
    expect(api.reportEpisode).not.toHaveBeenCalled();
  });
});

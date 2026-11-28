import { act, screen, userEvent } from '@testing-library/react-native';
import { router } from 'expo-router';

import { aSeriesCard, aSeriesDetail, createFakeApi } from './fakes';
import { createFakePush } from './fake-push';
import { renderApp } from './render';

const familyBusiness = aSeriesDetail({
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

/** Notifications are already on, so no primer covers what these tests look at. */
const notificationsOn = () => createFakePush({ permission: 'granted' });

describe('Reminders', () => {
  it('sets a Reminder on a Coming soon Series page, confirms it with the Drop date, and removes it again', async () => {
    const api = createFakeApi({ series: [{ series: familyBusiness, episodes: [] }] });
    const user = userEvent.setup();
    await renderApp({ api, push: notificationsOn(), initialUrl: '/series/family-business' });

    await user.press(await screen.findByRole('button', { name: 'Remind me' }));

    expect(await screen.findByText('All set! It drops Jan 15, and we’ll tell you the moment it’s Live.')).toBeOnTheScreen();
    expect(screen.getByRole('button', { name: 'Reminder set' })).toBeOnTheScreen();
    expect(api.setReminder).toHaveBeenCalledWith(expect.any(String), 3);

    await user.press(screen.getByRole('button', { name: 'Reminder set' }));

    expect(await screen.findByRole('button', { name: 'Remind me' })).toBeOnTheScreen();
    expect(api.removeReminder).toHaveBeenCalledWith(expect.any(String), 3);
    expect(screen.queryByText(/All set/)).not.toBeOnTheScreen();
  });

  it('shows a Reminder the Viewer set before as set, and offers none on a Live Series', async () => {
    const missMalfoid = aSeriesDetail({ id: 1, slug: 'miss-malfoid', status: 'live' });
    const api = createFakeApi({
      series: [
        { series: { ...familyBusiness, reminded: true }, episodes: [] },
        { series: missMalfoid, episodes: [] },
      ],
    });
    await renderApp({ api, push: notificationsOn(), initialUrl: '/series/family-business' });

    expect(await screen.findByRole('button', { name: 'Reminder set' })).toBeOnTheScreen();

    await screen.unmount();
    await renderApp({ api, push: notificationsOn(), initialUrl: '/series/miss-malfoid' });

    expect(await screen.findByRole('heading', { name: 'Miss Malfoid' })).toBeOnTheScreen();
    expect(screen.queryByRole('button', { name: 'Remind me' })).not.toBeOnTheScreen();
  });

  it('sets a Reminder from a Coming soon card in Discover, which the Series page then shows', async () => {
    const missMalfoid = aSeriesCard({ id: 1, slug: 'miss-malfoid', title: 'Miss Malfoid' });
    const api = createFakeApi({
      discover: [
        { trope: 'enemies_to_lovers', label: 'Enemies to lovers', series: [missMalfoid] },
        { trope: 'found_family', label: 'Found family', series: [familyBusiness] },
      ],
      series: [{ series: familyBusiness, episodes: [] }],
    });
    const user = userEvent.setup();
    await renderApp({ api, push: notificationsOn(), initialUrl: '/discover' });

    // Only the Coming soon card has one.
    expect(await screen.findAllByRole('button', { name: 'Remind me' })).toHaveLength(1);
    await user.press(screen.getByRole('button', { name: 'Remind me' }));

    expect(await screen.findByRole('button', { name: 'Reminder set' })).toBeOnTheScreen();
    expect(screen.getByText('All set! It drops Jan 15, and we’ll tell you the moment it’s Live.')).toBeOnTheScreen();
    expect(api.setReminder).toHaveBeenCalledWith(expect.any(String), 3);

    await user.press(screen.getByRole('link', { name: /^Family Business/ }));

    expect(await screen.findByRole('heading', { name: 'Family Business' })).toBeOnTheScreen();
    expect(screen.getByRole('button', { name: 'Reminder set' })).toBeOnTheScreen();
  });

  it('shows a Reminder set on the Series page on its Discover card too, back where the Viewer came from', async () => {
    const api = createFakeApi({
      discover: [{ trope: 'found_family', label: 'Found family', series: [familyBusiness] }],
      series: [{ series: familyBusiness, episodes: [] }],
    });
    const user = userEvent.setup();
    await renderApp({ api, push: notificationsOn(), initialUrl: '/discover' });
    await user.press(await screen.findByRole('link', { name: /^Family Business/ }));
    await user.press(await screen.findByRole('button', { name: 'Remind me' }));
    expect(await screen.findByRole('button', { name: 'Reminder set' })).toBeOnTheScreen();

    // The back gesture: the native header's button isn't rendered in tests.
    await act(async () => router.back());

    expect(await screen.findByRole('heading', { name: 'Discover' })).toBeOnTheScreen();
    expect(screen.getByRole('button', { name: 'Reminder set' })).toBeOnTheScreen();
    expect(api.getDiscover).toHaveBeenCalledTimes(1);
  });

  it('says so when the Reminder can’t be set, and leaves it off', async () => {
    const api = createFakeApi({ series: [{ series: familyBusiness, episodes: [] }] });
    api.setReminder.mockRejectedValueOnce(new TypeError('Network request failed'));
    const user = userEvent.setup();
    await renderApp({ api, push: notificationsOn(), initialUrl: '/series/family-business' });

    await user.press(await screen.findByRole('button', { name: 'Remind me' }));

    expect(await screen.findByText('Couldn’t set the reminder. Try again.')).toBeOnTheScreen();
    expect(screen.getByRole('button', { name: 'Remind me' })).toBeOnTheScreen();
  });
});

import { act, screen, userEvent, waitFor } from '@testing-library/react-native';

import { ApiError } from '@/api/client';
import type { ContinueWatchingItem, SeriesCard } from '@/api/types';

import { expectAccessibleNames } from './accessible-names';
import { createFakePlayer } from './fake-player';
import { aFeedItem, aSeriesCard, anEpisode, createFakeApi } from './fakes';
import { renderApp } from './render';

const missMalfoid = aSeriesCard({ id: 1, slug: 'miss-malfoid', title: 'Miss Malfoid', episode_count: 20 });
const twelfthNight = aSeriesCard({
  id: 2,
  slug: 'twelfth-night',
  title: 'Twelfth Night Shift',
  world: 'Supernatural',
  trope: 'found_family',
  trope_label: 'Found family',
  episode_count: 12,
});

/** A Series in Continue watching at episode `number` (Episode ids are 100 + number). */
function resumeAt(series: SeriesCard, number: number, positionSeconds = 0): ContinueWatchingItem {
  return {
    series,
    episode: anEpisode({ id: 100 + number, number, title: `Episode ${number}`, progress_seconds: positionSeconds }),
    position_seconds: positionSeconds,
  };
}

function discoverWith(continueWatching: ContinueWatchingItem[]) {
  return createFakeApi({
    discover: [
      { trope: 'enemies_to_lovers', label: 'Enemies to lovers', series: [missMalfoid] },
      { trope: 'found_family', label: 'Found family', series: [twelfthNight] },
    ],
    continueWatching,
    feed: [3, 4, 5].map((number) => aFeedItem({ episode: { number }, series: missMalfoid })),
  });
}

function expectHeadings(names: string[]) {
  expectAccessibleNames(screen.getAllByRole('heading'), names);
}

describe('Continue watching', () => {
  it('heads Discover with each started Series at its Resume point, most recent first', async () => {
    await renderApp({
      api: discoverWith([resumeAt(twelfthNight, 2, 31), resumeAt(missMalfoid, 3, 21)]),
      initialUrl: '/discover',
    });

    expect(await screen.findByRole('heading', { name: 'Continue watching' })).toBeOnTheScreen();
    expectHeadings(['Discover', 'Continue watching', 'Enemies to lovers', 'Found family']);
    expect(screen.getByRole('button', { name: 'Resume Twelfth Night Shift, EP 2 of 12' })).toBeOnTheScreen();
    expect(screen.getByRole('button', { name: 'Resume Miss Malfoid, EP 3 of 20' })).toBeOnTheScreen();
  });

  it('isn’t there before the Viewer has started anything', async () => {
    await renderApp({ api: discoverWith([]), initialUrl: '/discover' });

    expect(await screen.findByRole('heading', { name: 'Enemies to lovers' })).toBeOnTheScreen();
    expectHeadings(['Discover', 'Enemies to lovers', 'Found family']);
  });

  it('plays the Resume point in For You', async () => {
    const api = discoverWith([resumeAt(missMalfoid, 3, 21)]);
    const player = createFakePlayer();
    const user = userEvent.setup();
    await renderApp({ api, player, initialUrl: '/discover' });

    await user.press(await screen.findByRole('button', { name: 'Resume Miss Malfoid, EP 3 of 20' }));

    expect(await screen.findByLabelText('For You feed')).toBeOnTheScreen();
    expect(screen.queryByRole('heading', { name: 'Discover' })).not.toBeOnTheScreen();
    expect(screen.getByText('EP 3 of 20')).toBeOnTheScreen();
    expect(api.getFeed).toHaveBeenLastCalledWith(expect.any(String), { from_episode: 103 });
    expect(screen.getAllByLabelText('For You feed', { includeHiddenElements: true })).toHaveLength(1);
    await waitFor(() => expect(player.source?.url).toBe('https://bunny.test/episode-103/playlist.m3u8'));
    expect(player.isPlaying()).toBe(true);
  });

  it('moves an already open For You to the Resume point', async () => {
    const api = discoverWith([resumeAt(missMalfoid, 4)]);
    const player = createFakePlayer();
    const user = userEvent.setup();
    await renderApp({ api, player });
    expect(await screen.findByText('EP 3 of 20')).toBeOnTheScreen();
    await user.press(screen.getByRole('button', { name: /Discover/ }));

    await user.press(await screen.findByRole('button', { name: 'Resume Miss Malfoid, EP 4 of 20' }));

    expect(await screen.findByLabelText('For You feed')).toBeOnTheScreen();
    expect(await screen.findByText('EP 4 of 20')).toBeOnTheScreen();
    expect(screen.getAllByLabelText('For You feed', { includeHiddenElements: true })).toHaveLength(1);
    await waitFor(() => expect(player.source?.url).toBe('https://bunny.test/episode-104/playlist.m3u8'));
  });

  it('removes a Series from the row', async () => {
    const api = discoverWith([resumeAt(twelfthNight, 2), resumeAt(missMalfoid, 3)]);
    const user = userEvent.setup();
    await renderApp({ api, initialUrl: '/discover' });

    await user.press(await screen.findByRole('button', { name: 'Remove Miss Malfoid from Continue watching' }));

    expect(screen.queryByRole('button', { name: /^Resume Miss Malfoid/ })).not.toBeOnTheScreen();
    expect(screen.getByRole('button', { name: 'Resume Twelfth Night Shift, EP 2 of 12' })).toBeOnTheScreen();
    expect(api.removeFromContinueWatching).toHaveBeenCalledWith(expect.any(String), 1);
  });

  it('goes away once its last Series is removed', async () => {
    const user = userEvent.setup();
    await renderApp({ api: discoverWith([resumeAt(missMalfoid, 3)]), initialUrl: '/discover' });

    await user.press(await screen.findByRole('button', { name: 'Remove Miss Malfoid from Continue watching' }));

    expect(screen.queryByRole('heading', { name: 'Continue watching' })).not.toBeOnTheScreen();
  });

  it('puts the Series back when the API refuses to remove it', async () => {
    const api = discoverWith([resumeAt(missMalfoid, 3)]);
    let refuse!: (error: unknown) => void;
    api.removeFromContinueWatching.mockReturnValueOnce(
      new Promise((_, reject) => {
        refuse = reject;
      }),
    );
    const user = userEvent.setup();
    await renderApp({ api, initialUrl: '/discover' });

    await user.press(await screen.findByRole('button', { name: 'Remove Miss Malfoid from Continue watching' }));
    expect(screen.queryByRole('button', { name: /^Resume Miss Malfoid/ })).not.toBeOnTheScreen();

    await act(async () => refuse(new ApiError(500, { message: 'Server Error' })));

    expect(await screen.findByRole('button', { name: 'Resume Miss Malfoid, EP 3 of 20' })).toBeOnTheScreen();
  });

  it('catches up with what the Viewer watched when they come back to Discover', async () => {
    const api = discoverWith([resumeAt(missMalfoid, 3)]);
    const user = userEvent.setup();
    await renderApp({ api, initialUrl: '/discover' });
    expect(await screen.findByRole('button', { name: 'Resume Miss Malfoid, EP 3 of 20' })).toBeOnTheScreen();

    await user.press(screen.getByRole('button', { name: /For You/ }));
    expect(await screen.findByText('EP 3 of 20')).toBeOnTheScreen();
    api.getContinueWatching.mockResolvedValueOnce({ items: [resumeAt(missMalfoid, 4)] });
    await user.press(screen.getByRole('button', { name: /Discover/ }));

    expect(await screen.findByRole('button', { name: 'Resume Miss Malfoid, EP 4 of 20' })).toBeOnTheScreen();
  });
});

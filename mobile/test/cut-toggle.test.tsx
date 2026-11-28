import { screen, userEvent, waitFor } from '@testing-library/react-native';
import { Dimensions } from 'react-native';

import type { CutKind, FeedItem, Playback } from '@/api/types';

import { createFakePlayer } from './fake-player';
import { aFeedItem, createFakeApi } from './fakes';
import { renderApp } from './render';

/** Free episodes of Miss Malfoid (ids are 100 + number). */
function freeEpisodes(numbers: number[]): FeedItem[] {
  return numbers.map((number) => aFeedItem({ episode: { number, access: 'granted' } }));
}

/** Playback answers that offer both the Anime and the Real Cut of each Episode. */
function bothCuts(numbers: number[]): Record<number, Partial<Playback>> {
  const cuts: CutKind[] = ['anime', 'real'];
  return Object.fromEntries(numbers.map((number) => [100 + number, { available_cuts: cuts }]));
}

const PAGE = Dimensions.get('window').height;

describe('the Anime | Real toggle', () => {
  it('switches to the other Cut at the same moment and saves the choice on the Viewer', async () => {
    const api = createFakeApi({ feed: freeEpisodes([1, 2]), playback: bothCuts([1, 2]) });
    const player = createFakePlayer();
    const user = userEvent.setup();
    await renderApp({ api, player });
    await waitFor(() => expect(player.isPlaying()).toBe(true));
    expect(screen.getByRole('tab', { name: 'Anime' })).toBeSelected();
    await player.emitTimeUpdate(21.4);

    await user.press(screen.getByRole('tab', { name: 'Real' }));

    await waitFor(() =>
      expect(player.source).toEqual({ url: 'https://bunny.test/episode-101-real/playlist.m3u8', startAtSeconds: 21.4 }),
    );
    expect(player.isPlaying()).toBe(true);
    expect(screen.getByRole('tab', { name: 'Real' })).toBeSelected();
    expect(screen.getByRole('tab', { name: 'Anime' })).not.toBeSelected();
    expect(api.startPlayback).toHaveBeenCalledWith(expect.any(String), 101, { cut: 'real' });
    expect(api.updateMe).toHaveBeenCalledWith(expect.any(String), { preferred_cut: 'real' });
  });

  it('plays the next Episodes in the Cut the Viewer chose', async () => {
    const api = createFakeApi({ feed: freeEpisodes([1, 2, 3]), playback: bothCuts([1, 2, 3]) });
    const player = createFakePlayer();
    const user = userEvent.setup();
    await renderApp({ api, player });
    await waitFor(() => expect(player.isPlaying()).toBe(true));
    await user.press(screen.getByRole('tab', { name: 'Real' }));
    await waitFor(() => expect(player.source?.url).toBe('https://bunny.test/episode-101-real/playlist.m3u8'));

    await user.scrollTo(screen.getByLabelText('For You feed'), {
      y: PAGE / 2,
      momentumY: PAGE,
      layoutMeasurement: { width: 390, height: PAGE },
      contentSize: { width: 390, height: PAGE * 3 },
    });

    expect(await screen.findByText('EP 2 of 20')).toBeOnTheScreen();
    await waitFor(() =>
      expect(player.source).toEqual({ url: 'https://bunny.test/episode-102-real/playlist.m3u8', startAtSeconds: 0 }),
    );
    expect(screen.getByRole('tab', { name: 'Real' })).toBeSelected();
  });

  it('keeps playing the current Cut when the other one cannot load', async () => {
    const api = createFakeApi({ feed: freeEpisodes([1, 2]), playback: bothCuts([1, 2]) });
    const player = createFakePlayer();
    const user = userEvent.setup();
    await renderApp({ api, player });
    await waitFor(() => expect(player.isPlaying()).toBe(true));
    api.startPlayback.mockRejectedValueOnce(new TypeError('Network request failed'));

    await user.press(screen.getByRole('tab', { name: 'Real' }));

    await waitFor(() => expect(api.startPlayback).toHaveBeenLastCalledWith(expect.any(String), 101, { cut: 'real' }));
    expect(player.source?.url).toBe('https://bunny.test/episode-101/playlist.m3u8');
    expect(player.isPlaying()).toBe(true);
    expect(screen.getByRole('tab', { name: 'Anime' })).toBeSelected();
    expect(api.updateMe).not.toHaveBeenCalled();
  });

  it('is hidden when the Episode has only one Cut', async () => {
    const player = createFakePlayer();
    await renderApp({ api: createFakeApi({ feed: freeEpisodes([1, 2]) }), player });
    await waitFor(() => expect(player.isPlaying()).toBe(true));

    expect(screen.getByText('EP 1 of 20')).toBeOnTheScreen();
    expect(screen.queryByRole('tab', { name: 'Anime' })).not.toBeOnTheScreen();
    expect(screen.queryByRole('tab', { name: 'Real' })).not.toBeOnTheScreen();
  });
});

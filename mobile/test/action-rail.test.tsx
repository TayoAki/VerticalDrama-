import { act, screen, userEvent, waitFor } from '@testing-library/react-native';
import { Dimensions, Share } from 'react-native';

import { ApiError } from '@/api/client';
import type { FeedItem, LikeResponse, SaveResponse } from '@/api/types';

import { aFeedItem, createFakeApi } from './fakes';
import { renderApp } from './render';

/** Miss Malfoid from episode 3 (ids are 100 + number), which 41 fans like. */
function missMalfoidFrom3(): FeedItem[] {
  return [3, 4, 5].map((number) =>
    aFeedItem({
      episode: { number, title: `Episode ${number}` },
      series: { id: 1, slug: 'miss-malfoid', title: 'Miss Malfoid', episode_count: 20 },
      like_count: number === 3 ? 41 : 7,
    }),
  );
}

type User = ReturnType<typeof userEvent.setup>;

const PAGE = Dimensions.get('window').height;

/** Swipes the feed until `page` (0 is the first) settles on screen. */
async function swipeToPage(user: User, page: number) {
  await user.scrollTo(screen.getByLabelText('For You feed'), {
    y: page * PAGE - PAGE / 2,
    momentumY: page * PAGE,
    layoutMeasurement: { width: 390, height: PAGE },
    contentSize: { width: 390, height: PAGE * 3 },
  });
}

/** A promise the test settles itself, to hold an API call in flight. */
function deferred<T>() {
  let resolve!: (value: T) => void;
  let reject!: (error: unknown) => void;
  const promise = new Promise<T>((settle, fail) => {
    resolve = settle;
    reject = fail;
  });
  return { promise, resolve, reject };
}

describe('the action rail', () => {
  describe('like', () => {
    it('likes the Episode on screen, and a second tap takes the like back', async () => {
      const api = createFakeApi({ feed: missMalfoidFrom3() });
      const user = userEvent.setup();
      await renderApp({ api });

      await user.press(await screen.findByRole('button', { name: 'Like, 41 likes' }));

      expect(screen.getByRole('button', { name: 'Like, 42 likes' })).toBeSelected();
      expect(screen.getByText('42')).toBeOnTheScreen();
      expect(api.likeEpisode).toHaveBeenCalledWith(expect.any(String), 103);

      await user.press(screen.getByRole('button', { name: 'Like, 42 likes' }));

      expect(screen.getByRole('button', { name: 'Like, 41 likes' })).not.toBeSelected();
      expect(api.unlikeEpisode).toHaveBeenCalledWith(expect.any(String), 103);
    });

    it('shows the like at once, then the count the API answers', async () => {
      const api = createFakeApi({ feed: missMalfoidFrom3() });
      const answer = deferred<LikeResponse>();
      api.likeEpisode.mockReturnValueOnce(answer.promise);
      const user = userEvent.setup();
      await renderApp({ api });

      await user.press(await screen.findByRole('button', { name: 'Like, 41 likes' }));
      expect(screen.getByRole('button', { name: 'Like, 42 likes' })).toBeSelected();

      // Other fans liked it meanwhile.
      await act(async () => answer.resolve({ liked: true, like_count: 45 }));

      expect(screen.getByRole('button', { name: 'Like, 45 likes' })).toBeSelected();
    });

    it('keeps the Viewer’s last tap when an earlier answer arrives late', async () => {
      const api = createFakeApi({ feed: missMalfoidFrom3() });
      const lateLike = deferred<LikeResponse>();
      api.likeEpisode.mockReturnValueOnce(lateLike.promise);
      const user = userEvent.setup();
      await renderApp({ api });

      await user.press(await screen.findByRole('button', { name: 'Like, 41 likes' }));
      await user.press(screen.getByRole('button', { name: 'Like, 42 likes' }));
      await waitFor(() => expect(api.unlikeEpisode).toHaveBeenCalled());
      await act(async () => lateLike.resolve({ liked: true, like_count: 42 }));

      expect(screen.getByRole('button', { name: 'Like, 41 likes' })).not.toBeSelected();
    });

    it('takes the like back when the API refuses it', async () => {
      const api = createFakeApi({ feed: missMalfoidFrom3() });
      const answer = deferred<LikeResponse>();
      api.likeEpisode.mockReturnValueOnce(answer.promise);
      const user = userEvent.setup();
      await renderApp({ api });

      await user.press(await screen.findByRole('button', { name: 'Like, 41 likes' }));
      expect(screen.getByRole('button', { name: 'Like, 42 likes' })).toBeSelected();

      await act(async () => answer.reject(new ApiError(500, { message: 'Server Error' })));

      await waitFor(() => expect(screen.getByRole('button', { name: 'Like, 41 likes' })).not.toBeSelected());
    });

    it('can’t like an Episode nobody can watch right now', async () => {
      const api = createFakeApi({
        feed: [aFeedItem({ episode: { number: 3, access: 'unavailable' }, like_count: 41 })],
      });
      await renderApp({ api });

      expect(await screen.findByRole('button', { name: 'Like, 41 likes' })).toBeDisabled();
    });
  });

  describe('save', () => {
    it('saves the Series to My List, and “View” opens My List', async () => {
      const api = createFakeApi({ feed: missMalfoidFrom3() });
      const user = userEvent.setup();
      await renderApp({ api });

      await user.press(await screen.findByRole('button', { name: 'Save to My List' }));

      expect(screen.getByRole('button', { name: 'Save to My List' })).toBeSelected();
      expect(screen.getByText('Saved to My List')).toBeOnTheScreen();
      expect(api.saveToMyList).toHaveBeenCalledWith(expect.any(String), 1);

      await user.press(screen.getByRole('button', { name: 'View' }));

      expect(await screen.findByRole('heading', { name: 'My List' })).toBeOnTheScreen();
      expect(await screen.findByRole('link', { name: /^Miss Malfoid/ })).toBeOnTheScreen();
    });

    it('shows the Series as saved on its other Episodes too', async () => {
      const api = createFakeApi({ feed: missMalfoidFrom3() });
      const user = userEvent.setup();
      await renderApp({ api });
      await user.press(await screen.findByRole('button', { name: 'Save to My List' }));

      await swipeToPage(user, 1);

      expect(await screen.findByText('EP 4 of 20')).toBeOnTheScreen();
      expect(screen.getByRole('button', { name: 'Save to My List' })).toBeSelected();
    });

    it('takes the Series out of My List on a second tap', async () => {
      const api = createFakeApi({ feed: missMalfoidFrom3() });
      const user = userEvent.setup();
      await renderApp({ api });
      await user.press(await screen.findByRole('button', { name: 'Save to My List' }));

      await user.press(screen.getByRole('button', { name: 'Save to My List' }));

      expect(screen.getByRole('button', { name: 'Save to My List' })).not.toBeSelected();
      expect(screen.queryByText('Saved to My List')).not.toBeOnTheScreen();
      await waitFor(() => expect(api.removeFromMyList).toHaveBeenCalledWith(expect.any(String), 1));
    });

    it('takes the save back when the API refuses it', async () => {
      const api = createFakeApi({ feed: missMalfoidFrom3() });
      const answer = deferred<SaveResponse>();
      api.saveToMyList.mockReturnValueOnce(answer.promise);
      const user = userEvent.setup();
      await renderApp({ api });

      await user.press(await screen.findByRole('button', { name: 'Save to My List' }));
      expect(screen.getByRole('button', { name: 'Save to My List' })).toBeSelected();

      await act(async () => answer.reject(new ApiError(500, { message: 'Server Error' })));

      await waitFor(() => expect(screen.getByRole('button', { name: 'Save to My List' })).not.toBeSelected());
      expect(screen.queryByText('Saved to My List')).not.toBeOnTheScreen();
    });
  });

  describe('share', () => {
    // The native share sheet is outside the app.
    afterEach(() => jest.restoreAllMocks());

    it('opens the share sheet with a link to the exact Episode, named in the message', async () => {
      const share = jest.spyOn(Share, 'share').mockResolvedValue({ action: Share.sharedAction, activityType: undefined });
      const user = userEvent.setup();
      await renderApp({ api: createFakeApi({ feed: missMalfoidFrom3() }) });

      await user.press(await screen.findByRole('button', { name: 'Share' }));

      expect(share).toHaveBeenCalledTimes(1);
      expect(share.mock.calls[0]?.[0]).toEqual({
        title: 'Miss Malfoid · EP 3',
        message: 'Watch Miss Malfoid · EP 3 on Headcanon https://headcanon.test/s/miss-malfoid/e/3',
      });
    });

    it('names the Episode on screen after a swipe', async () => {
      const share = jest.spyOn(Share, 'share').mockResolvedValue({ action: Share.dismissedAction, activityType: undefined });
      const user = userEvent.setup();
      await renderApp({ api: createFakeApi({ feed: missMalfoidFrom3() }) });
      expect(await screen.findByText('EP 3 of 20')).toBeOnTheScreen();
      await swipeToPage(user, 1);
      expect(await screen.findByText('EP 4 of 20')).toBeOnTheScreen();

      await user.press(screen.getByRole('button', { name: 'Share' }));

      expect(share.mock.calls[0]?.[0].message).toBe(
        'Watch Miss Malfoid · EP 4 on Headcanon https://headcanon.test/s/miss-malfoid/e/4',
      );
    });
  });
});

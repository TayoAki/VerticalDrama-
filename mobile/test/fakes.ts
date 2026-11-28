import { ApiError, type ApiClient } from '@/api/client';
import type {
  CastBallotRequest,
  ContinueWatchingItem,
  DiscoverSection,
  EpisodeAccess,
  EpisodeSummary,
  FeedItem,
  FeedQuery,
  LikeResponse,
  Playback,
  PlaybackRequest,
  ProgressRequest,
  PushTokenRequest,
  ReportRequest,
  SeriesCard,
  SeriesDetail,
  SeriesResponse,
  Viewer,
  Vote,
} from '@/api/types';

import { createFakeRevenueCat, type FakeRevenueCat } from './fake-purchases';

export function aViewer(overrides: Partial<Viewer> = {}): Viewer {
  return {
    id: 'viewer-1',
    preferred_cut: 'anime',
    has_plus: false,
    plus_expires_at: null,
    plus_will_renew: false,
    signed_in: false,
    ...overrides,
  };
}

export function aSeriesCard(overrides: Partial<SeriesCard> = {}): SeriesCard {
  return {
    id: 1,
    slug: 'miss-malfoid',
    title: 'Miss Malfoid',
    world: 'Harry Potter',
    trope: 'enemies_to_lovers',
    trope_label: 'Enemies to lovers',
    status: 'live',
    drops_at: '2026-11-01T17:00:00.000000Z',
    poster_url: null,
    episode_count: 20,
    free_episode_count: 7,
    saved: false,
    reminded: false,
    ...overrides,
  };
}

export function aSeriesDetail(overrides: Partial<SeriesDetail> = {}): SeriesDetail {
  return {
    ...aSeriesCard(),
    synopsis: 'Eighth year at Hogwarts, and she keeps falling into Harry Potter’s arms.',
    partner_name: null,
    ...overrides,
  };
}

export function anEpisode(overrides: Partial<EpisodeSummary> = {}): EpisodeSummary {
  const number = overrides.number ?? 1;
  return {
    id: number,
    number,
    title: `Episode ${number}`,
    access: 'granted',
    progress_seconds: 0,
    completed: false,
    frame_url: null,
    ...overrides,
  };
}

type FeedItemOverrides = Partial<Omit<FeedItem, 'episode' | 'series'>> & {
  episode?: Partial<EpisodeSummary>;
  series?: Partial<SeriesCard>;
};

/** A For You item: an Episode of Miss Malfoid unless overridden. Episode ids default to 100 + number. */
export function aFeedItem({ episode = {}, series = {}, ...overrides }: FeedItemOverrides = {}): FeedItem {
  const card = aSeriesCard(series);
  const summary = anEpisode({ id: 100 + (episode.number ?? 1), ...episode });
  return {
    episode: summary,
    series: card,
    episode_count: card.episode_count,
    like_count: 0,
    liked: false,
    share_url: `https://headcanon.test/s/${card.slug}/e/${summary.number}`,
    poster_url: card.poster_url,
    has_vote: false,
    voted_for_this: false,
    ...overrides,
  };
}

/**
 * What POST /episodes/{id}/playback answers for a granted Episode. The Anime
 * Cut plays `…/episode-{id}/playlist.m3u8` and the Real Cut `…/episode-{id}-real/…`.
 */
export function aPlayback(episodeId: number, overrides: Partial<Playback> = {}): Playback {
  const cut = overrides.cut ?? 'anime';
  return {
    url: `https://bunny.test/episode-${episodeId}${cut === 'real' ? '-real' : ''}/playlist.m3u8`,
    expires_at: '2026-12-01T18:00:00.000000Z',
    cut,
    available_cuts: ['anime'],
    cliffhanger_at_seconds: 55,
    resume_at_seconds: 0,
    ...overrides,
  };
}

/**
 * A Vote as the backend holds it. Each Option's `ballot_count` is the true
 * count, which the fake API hides until the Viewer votes or the Vote closes,
 * as the backend does. Option ids are 11 and 12 unless overridden.
 */
export function aVote(overrides: Partial<Vote> = {}): Vote {
  return {
    id: 1,
    question: 'Paired with Harry for the year. What does she do?',
    status: 'open',
    closes_at: null,
    options: [
      { id: 11, label: '“Professor, I want a new partner.”', ballot_count: 2 },
      { id: 12, label: 'She shrinks his ego. Literally.', ballot_count: 4 },
    ],
    my_option_id: null,
    winning_option_id: null,
    next_episode_drops_at: null,
    ...overrides,
  };
}

/** A Vote as the Viewer may see it: counts and percentages only once they voted or it closed. */
function asSeenByViewer(vote: Vote): Vote {
  const { total_ballots: _total, ...rest } = vote;
  if (vote.my_option_id === null && vote.status !== 'closed') {
    return { ...rest, options: vote.options.map(({ id, label }) => ({ id, label })) };
  }
  const total = vote.options.reduce((sum, option) => sum + (option.ballot_count ?? 0), 0);
  return {
    ...rest,
    options: vote.options.map((option) => ({
      ...option,
      ballot_count: option.ballot_count ?? 0,
      percent: total === 0 ? 0 : Math.round(((option.ballot_count ?? 0) * 100) / total),
    })),
    total_ballots: total,
  };
}

/** What the fake API's catalogue endpoints answer. */
export type FakeCatalogue = {
  /** GET /discover's sections, in the order the backend would send them. */
  discover?: DiscoverSection[];
  /**
   * GET /series/{slug} answers for each of these; any other slug is a 404.
   * Discover and the Series page show `reminded` as the Viewer set it: PUT and
   * DELETE /series/{id}/reminder change it, and a Live Series gets none.
   */
  series?: SeriesResponse[];
  /**
   * GET /feed's items, from the Resume point on. With `from_episode`, the feed
   * starts at that Episode instead. POST /episodes/{id}/playback answers for
   * these: `aPlayback` when granted, 402 with the Paywall when locked, else 404.
   * Like the backend, playback plays the Cut asked for (else the Viewer's
   * preferred Cut) when it is one of `available_cuts`, and otherwise the first.
   */
  feed?: FeedItem[];
  /** Overrides playback's answer for a granted Episode, by Episode id (e.g. `available_cuts`). */
  playback?: Record<number, Partial<Playback>>;
  /**
   * RevenueCat, which the backend mirrors: a Viewer starts with the Plus it
   * records for them, and POST /me/plus/refresh reads it again. A Viewer with
   * Plus gets every Locked episode as granted, in the feed, on the Series page
   * and in playback.
   */
  revenueCat?: FakeRevenueCat;
  /**
   * Each Episode's Vote (see `aVote`), by Episode id. POST /votes/{id}/ballots
   * counts a Ballot in it like the backend: 403 unless the feed lists the
   * Episode as granted (for this Viewer), 422 once closed, 409 after the Viewer voted.
   */
  votes?: Record<number, Vote>;
  /**
   * GET /my-list's Series, most recently saved first. PUT /series/{id}/save
   * puts any Series the fake knows (from the feed, Discover or a Series page)
   * at the front, and DELETE takes it out, as the backend does.
   */
  myList?: SeriesCard[];
  /** GET /continue-watching's items. DELETE /continue-watching/{series_id} removes one. */
  continueWatching?: ContinueWatchingItem[];
  /**
   * Viewers already linked to an Apple identity, by the identity's `sub`
   * (see `createFakeAppleSignIn`), e.g. the person's Viewer from their old
   * phone. POST /auth/apple with that identity merges this phone's Viewer into
   * it, as the backend does: it answers with that Viewer, with the Plus that
   * lasts longer of the two, and the old token stops working. Any other
   * identity is linked to this phone's Viewer.
   */
  appleAccounts?: Record<string, Viewer>;
};

/** The identity token the fake Sign in with Apple issues for an Apple identity, which the fake API accepts. */
export function anAppleIdentityToken(sub: string): string {
  return `apple-identity:${sub}`;
}

/**
 * An in-memory Headcanon API that behaves like the backend: registering is
 * idempotent per install, every registration issues a new token, and a token
 * the API never issued gets a 401. Each endpoint is a jest.fn, so a test can
 * override one (`api.getMe.mockRejectedValueOnce(...)`) or check it was called.
 */
export function createFakeApi({
  discover = [],
  series = [],
  feed = [],
  playback = {},
  revenueCat = createFakeRevenueCat(),
  votes = {},
  myList = [],
  continueWatching = [],
  appleAccounts = {},
}: FakeCatalogue = {}) {
  const votesByEpisode = new Map(Object.entries(votes).map(([episodeId, vote]) => [Number(episodeId), vote]));
  // Likes the Viewer changed, by Episode id, over what the feed lists.
  const likes = new Map<number, LikeResponse>();
  let saved = myList.map((card) => ({ ...card, saved: true }));
  let continuing = [...continueWatching];
  const knownSeries: SeriesCard[] = [
    ...feed.map((item) => item.series),
    ...discover.flatMap((section) => section.series),
    ...series.map((page) => page.series),
    ...continueWatching.map((item) => item.series),
  ];
  // The Series with a Reminder, by id: those the catalogue lists as reminded, then as set and removed.
  const reminders = new Set(knownSeries.filter((card) => card.reminded).map((card) => card.id));

  function withReminder<T extends SeriesCard>(card: T): T {
    return { ...card, reminded: reminders.has(card.id) };
  }

  function likesOf(episodeId: number): LikeResponse {
    const item = feed.find((candidate) => candidate.episode.id === episodeId);
    if (!item || item.episode.access === 'unavailable') {
      throw new ApiError(404, { message: 'Not Found' });
    }
    return likes.get(episodeId) ?? { liked: item.liked, like_count: item.like_count };
  }

  function seriesCard(seriesId: number): SeriesCard {
    const card = knownSeries.find((candidate) => candidate.id === seriesId);
    if (!card) {
      throw new ApiError(404, { message: 'Not Found' });
    }
    return card;
  }
  const viewers = new Map<string, Viewer>();
  const viewerIdByInstall = new Map<string, string>();
  const viewerIdByToken = new Map<string, string>();
  let tokensIssued = 0;
  let viewersRegistered = 0;
  const viewerIdByAppleSub = new Map<string, string>();
  for (const [sub, linked] of Object.entries(appleAccounts)) {
    viewers.set(linked.id, { ...linked, signed_in: true });
    viewerIdByAppleSub.set(sub, linked.id);
  }

  function issueToken(viewerId: string): string {
    const token = `token-${++tokensIssued}`;
    viewerIdByToken.set(token, viewerId);
    return token;
  }

  function revokeTokensOf(viewerId: string, only?: string) {
    for (const [token, owner] of viewerIdByToken) {
      if (owner === viewerId && (only === undefined || token === only)) {
        viewerIdByToken.delete(token);
      }
    }
  }

  function viewerFor(token: string): Viewer {
    const viewer = viewers.get(viewerIdByToken.get(token) ?? '');
    if (!viewer) {
      throw new ApiError(401, { message: 'Unauthenticated.' });
    }
    return viewer;
  }

  /** The Viewer with the Plus RevenueCat records for them now. */
  function mirrorPlus(viewer: Viewer): Viewer {
    const plus = revenueCat.plusOf(viewer.id);
    return {
      ...viewer,
      has_plus: plus !== null && plus.active !== false,
      plus_expires_at: plus?.expires_at ?? null,
      plus_will_renew: plus?.will_renew ?? false,
    };
  }

  /** Episode access for this Viewer: Plus unlocks every Locked episode. */
  function accessFor(viewer: Viewer, access: EpisodeAccess): EpisodeAccess {
    return access === 'locked' && viewer.has_plus ? 'granted' : access;
  }

  function withAccess<T extends { episode: EpisodeSummary }>(viewer: Viewer, item: T): T {
    return { ...item, episode: { ...item.episode, access: accessFor(viewer, item.episode.access) } };
  }

  return {
    registerViewer: jest.fn(async ({ install_id }: Parameters<ApiClient['registerViewer']>[0]) => {
      let id = viewerIdByInstall.get(install_id);
      if (!id) {
        id = `viewer-${++viewersRegistered}`;
        viewerIdByInstall.set(install_id, id);
        viewers.set(id, mirrorPlus(aViewer({ id })));
      }
      return { viewer: viewers.get(id)!, token: issueToken(id) };
    }),

    getMe: jest.fn(async (token: string) => ({ viewer: viewerFor(token) })),

    refreshPlus: jest.fn(async (token: string) => {
      const viewer = mirrorPlus(viewerFor(token));
      viewers.set(viewer.id, viewer);
      return { viewer };
    }),

    updateMe: jest.fn(async (token: string, changes: Parameters<ApiClient['updateMe']>[1]) => {
      const viewer = { ...viewerFor(token), ...changes };
      viewers.set(viewer.id, viewer);
      return { viewer };
    }),

    getDiscover: jest.fn(async (token: string) => {
      viewerFor(token);
      return { sections: discover.map((section) => ({ ...section, series: section.series.map(withReminder) })) };
    }),

    getSeries: jest.fn(async (token: string, slug: string) => {
      const viewer = viewerFor(token);
      const found = series.find((response) => response.series.slug === slug);
      if (!found) {
        throw new ApiError(404, { message: 'Not Found' });
      }
      return {
        series: withReminder(found.series),
        episodes: found.episodes.map((episode) => ({ ...episode, access: accessFor(viewer, episode.access) })),
      };
    }),

    getFeed: jest.fn(async (token: string, { from_episode }: FeedQuery = {}) => {
      const viewer = viewerFor(token);
      const start = feed.findIndex((item) => item.episode.id === from_episode);
      return { items: (start === -1 ? feed : feed.slice(start)).map((item) => withAccess(viewer, item)) };
    }),

    startPlayback: jest.fn(async (token: string, episodeId: number, { cut }: PlaybackRequest = {}) => {
      const viewer = viewerFor(token);
      const found = feed.find((candidate) => candidate.episode.id === episodeId);
      const item = found && withAccess(viewer, found);
      if (item?.episode.access === 'locked') {
        throw new ApiError(402, {
          paywall: {
            series_id: item.series.id,
            series_title: item.series.title,
            episode_number: item.episode.number,
            remaining_episode_count: item.episode_count - item.episode.number + 1,
          },
        });
      }
      if (item?.episode.access !== 'granted') {
        throw new ApiError(404, { message: 'Not Found' });
      }
      const offered = aPlayback(episodeId, playback[episodeId]);
      const wanted = cut ?? viewer.preferred_cut;
      const playing = offered.available_cuts.includes(wanted) ? wanted : offered.available_cuts[0];
      return aPlayback(episodeId, { ...playback[episodeId], cut: playing });
    }),

    saveProgress: jest.fn(async (token: string, _episodeId: number, _body: ProgressRequest) => {
      viewerFor(token);
    }),

    getEpisodeVote: jest.fn(async (token: string, episodeId: number) => {
      viewerFor(token);
      const vote = votesByEpisode.get(episodeId);
      return { vote: vote ? asSeenByViewer(vote) : null };
    }),

    castBallot: jest.fn(async (token: string, voteId: number, { option_id }: CastBallotRequest) => {
      const viewer = viewerFor(token);
      const [episodeId, vote] = [...votesByEpisode].find(([, candidate]) => candidate.id === voteId) ?? [];
      if (episodeId === undefined || vote === undefined) {
        throw new ApiError(404, { message: 'Not Found' });
      }
      const listed = feed.find((item) => item.episode.id === episodeId)?.episode.access;
      if (listed === undefined || accessFor(viewer, listed) !== 'granted') {
        throw new ApiError(403, { message: 'Only Viewers who can watch this Episode vote on it.' });
      }
      if (vote.status === 'closed') {
        throw new ApiError(422, { message: 'This Vote has closed.' });
      }
      if (vote.my_option_id !== null) {
        throw new ApiError(409, { message: 'You already voted.' });
      }
      const counted: Vote = {
        ...vote,
        my_option_id: option_id,
        options: vote.options.map((option) =>
          option.id === option_id ? { ...option, ballot_count: (option.ballot_count ?? 0) + 1 } : option,
        ),
      };
      votesByEpisode.set(episodeId, counted);
      return { vote: asSeenByViewer(counted) };
    }),

    likeEpisode: jest.fn(async (token: string, episodeId: number) => {
      viewerFor(token);
      const was = likesOf(episodeId);
      const now = was.liked ? was : { liked: true, like_count: was.like_count + 1 };
      likes.set(episodeId, now);
      return now;
    }),

    unlikeEpisode: jest.fn(async (token: string, episodeId: number) => {
      viewerFor(token);
      const was = likesOf(episodeId);
      const now = was.liked ? { liked: false, like_count: was.like_count - 1 } : was;
      likes.set(episodeId, now);
      return now;
    }),

    saveToMyList: jest.fn(async (token: string, seriesId: number) => {
      viewerFor(token);
      const card = seriesCard(seriesId);
      if (!saved.some((candidate) => candidate.id === seriesId)) {
        saved = [{ ...card, saved: true }, ...saved];
      }
      return { saved: true };
    }),

    removeFromMyList: jest.fn(async (token: string, seriesId: number) => {
      viewerFor(token);
      seriesCard(seriesId);
      saved = saved.filter((candidate) => candidate.id !== seriesId);
      return { saved: false };
    }),

    getMyList: jest.fn(async (token: string) => {
      viewerFor(token);
      return { series: saved };
    }),

    getContinueWatching: jest.fn(async (token: string) => {
      viewerFor(token);
      return { items: continuing };
    }),

    removeFromContinueWatching: jest.fn(async (token: string, seriesId: number) => {
      viewerFor(token);
      seriesCard(seriesId);
      continuing = continuing.filter((item) => item.series.id !== seriesId);
    }),

    setReminder: jest.fn(async (token: string, seriesId: number) => {
      viewerFor(token);
      // Like the backend, a Live Series gets no Reminder: there is nothing to wait for.
      if (seriesCard(seriesId).status === 'live') {
        return { reminded: false };
      }
      reminders.add(seriesId);
      return { reminded: true };
    }),

    removeReminder: jest.fn(async (token: string, seriesId: number) => {
      viewerFor(token);
      seriesCard(seriesId);
      reminders.delete(seriesId);
      return { reminded: false };
    }),

    registerPushToken: jest.fn(async (token: string, _body: PushTokenRequest) => {
      viewerFor(token);
    }),

    signInWithApple: jest.fn(async (token: string, { identity_token }: Parameters<ApiClient['signInWithApple']>[1]) => {
      const current = viewerFor(token);
      const sub = identity_token.startsWith('apple-identity:') ? identity_token.slice('apple-identity:'.length) : null;
      if (!sub) {
        throw new ApiError(422, { message: 'Sign in with Apple didn’t work. Try again.', errors: { identity_token: ['…'] } });
      }
      const linkedId = viewerIdByAppleSub.get(sub);
      if (current.signed_in && linkedId !== current.id) {
        throw new ApiError(409, { message: 'You’re signed in with another Apple ID. Sign out first.' });
      }
      if (linkedId === undefined || linkedId === current.id) {
        const viewer = { ...current, signed_in: true };
        viewers.set(viewer.id, viewer);
        viewerIdByAppleSub.set(sub, viewer.id);
        return { viewer, token: issueToken(viewer.id) };
      }
      // The merge: the linked Viewer wins and keeps whichever Plus lasts longer.
      const [linked, merged] = [mirrorPlus(viewers.get(linkedId)!), mirrorPlus(current)];
      const longer = (merged.plus_expires_at ?? '') > (linked.plus_expires_at ?? '') ? merged : linked;
      const viewer: Viewer = {
        ...linked,
        has_plus: longer.has_plus,
        plus_expires_at: longer.plus_expires_at,
        plus_will_renew: longer.plus_will_renew,
      };
      viewers.set(viewer.id, viewer);
      viewers.delete(current.id);
      revokeTokensOf(current.id);
      return { viewer, token: issueToken(viewer.id) };
    }),

    signOut: jest.fn(async (token: string) => {
      revokeTokensOf(viewerFor(token).id, token);
    }),

    deleteMe: jest.fn(async (token: string) => {
      const { id } = viewerFor(token);
      viewers.delete(id);
      revokeTokensOf(id);
      for (const [key, owner] of [...viewerIdByInstall, ...viewerIdByAppleSub]) {
        if (owner === id) {
          viewerIdByInstall.delete(key);
          viewerIdByAppleSub.delete(key);
        }
      }
    }),

    reportEpisode: jest.fn(async (token: string, episodeId: number, { reason, details }: ReportRequest) => {
      viewerFor(token);
      const item = feed.find((candidate) => candidate.episode.id === episodeId);
      if (!item || item.episode.access === 'unavailable') {
        throw new ApiError(404, { message: 'Not Found' });
      }
      return { report: { id: 1, episode_id: episodeId, reason, details: details ?? null, status: 'open' as const } };
    }),
  } satisfies ApiClient;
}

import { ApiError, type ApiClient } from '@/api/client';
import type { DiscoverSection, EpisodeSummary, SeriesCard, SeriesDetail, SeriesResponse, Viewer } from '@/api/types';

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
    ...overrides,
  };
}

/** What the fake API's catalogue endpoints answer. */
export type FakeCatalogue = {
  /** GET /discover's sections, in the order the backend would send them. */
  discover?: DiscoverSection[];
  /** GET /series/{slug} answers for each of these; any other slug is a 404. */
  series?: SeriesResponse[];
};

/**
 * An in-memory Headcanon API that behaves like the backend: registering is
 * idempotent per install, every registration issues a new token, and a token
 * the API never issued gets a 401. Each endpoint is a jest.fn, so a test can
 * override one (`api.getMe.mockRejectedValueOnce(...)`) or check it was called.
 */
export function createFakeApi({ discover = [], series = [] }: FakeCatalogue = {}) {
  const viewers = new Map<string, Viewer>();
  const viewerIdByInstall = new Map<string, string>();
  const viewerIdByToken = new Map<string, string>();
  let tokensIssued = 0;

  function viewerFor(token: string): Viewer {
    const viewer = viewers.get(viewerIdByToken.get(token) ?? '');
    if (!viewer) {
      throw new ApiError(401, { message: 'Unauthenticated.' });
    }
    return viewer;
  }

  return {
    registerViewer: jest.fn(async ({ install_id }: Parameters<ApiClient['registerViewer']>[0]) => {
      let id = viewerIdByInstall.get(install_id);
      if (!id) {
        id = `viewer-${viewerIdByInstall.size + 1}`;
        viewerIdByInstall.set(install_id, id);
        viewers.set(id, aViewer({ id }));
      }
      const token = `token-${++tokensIssued}`;
      viewerIdByToken.set(token, id);
      return { viewer: viewers.get(id)!, token };
    }),

    getMe: jest.fn(async (token: string) => ({ viewer: viewerFor(token) })),

    updateMe: jest.fn(async (token: string, changes: Parameters<ApiClient['updateMe']>[1]) => {
      const viewer = { ...viewerFor(token), ...changes };
      viewers.set(viewer.id, viewer);
      return { viewer };
    }),

    getDiscover: jest.fn(async (token: string) => {
      viewerFor(token);
      return { sections: discover };
    }),

    getSeries: jest.fn(async (token: string, slug: string) => {
      viewerFor(token);
      const found = series.find((response) => response.series.slug === slug);
      if (!found) {
        throw new ApiError(404, { message: 'Not Found' });
      }
      return found;
    }),
  } satisfies ApiClient;
}

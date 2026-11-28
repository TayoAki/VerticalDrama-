import { ApiError, type ApiClient } from '@/api/client';
import type { Viewer } from '@/api/types';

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

/**
 * An in-memory Headcanon API that behaves like the backend: registering is
 * idempotent per install, every registration issues a new token, and a token
 * the API never issued gets a 401. Each endpoint is a jest.fn, so a test can
 * override one (`api.getMe.mockRejectedValueOnce(...)`) or check it was called.
 */
export function createFakeApi() {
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
  } satisfies ApiClient;
}

export type FakeApi = ReturnType<typeof createFakeApi>;

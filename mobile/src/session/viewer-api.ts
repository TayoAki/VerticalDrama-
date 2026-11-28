import type { ApiClient } from '@/api/client';
import type { UpdateMeRequest } from '@/api/types';

import type { ViewerSession } from './viewer-session';

/**
 * The API as the current Viewer: each endpoint of `ApiClient` that needs a
 * token, with the token supplied and a 401 handled by the session. Add a line
 * here for every authenticated endpoint you add to the client.
 */
export function createViewerApi(api: ApiClient, { authorized }: Pick<ViewerSession, 'authorized'>) {
  return {
    getMe: () => authorized((token) => api.getMe(token)),
    updateMe: (changes: UpdateMeRequest) => authorized((token) => api.updateMe(token, changes)),
    getDiscover: () => authorized((token) => api.getDiscover(token)),
    getSeries: (slug: string) => authorized((token) => api.getSeries(token, slug)),
  };
}

export type ViewerApi = ReturnType<typeof createViewerApi>;

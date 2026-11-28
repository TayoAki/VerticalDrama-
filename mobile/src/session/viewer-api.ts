import type { ApiClient } from '@/api/client';
import type { CastBallotRequest, FeedQuery, PlaybackRequest, ProgressRequest, UpdateMeRequest } from '@/api/types';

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
    refreshPlus: () => authorized((token) => api.refreshPlus(token)),
    getDiscover: () => authorized((token) => api.getDiscover(token)),
    getSeries: (slug: string) => authorized((token) => api.getSeries(token, slug)),
    getFeed: (query?: FeedQuery) => authorized((token) => api.getFeed(token, query)),
    startPlayback: (episodeId: number, body?: PlaybackRequest) =>
      authorized((token) => api.startPlayback(token, episodeId, body)),
    saveProgress: (episodeId: number, body: ProgressRequest) =>
      authorized((token) => api.saveProgress(token, episodeId, body)),
    getEpisodeVote: (episodeId: number) => authorized((token) => api.getEpisodeVote(token, episodeId)),
    castBallot: (voteId: number, body: CastBallotRequest) =>
      authorized((token) => api.castBallot(token, voteId, body)),
  };
}

export type ViewerApi = ReturnType<typeof createViewerApi>;

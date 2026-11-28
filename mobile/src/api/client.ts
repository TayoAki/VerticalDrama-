import type {
  CastBallotRequest,
  CastBallotResponse,
  ContinueWatchingResponse,
  DiscoverResponse,
  EpisodeVoteResponse,
  FeedQuery,
  FeedResponse,
  LikeResponse,
  MeResponse,
  MyListResponse,
  Playback,
  PlaybackRequest,
  ProgressRequest,
  PushTokenRequest,
  RefreshPlusResponse,
  RegisterViewerRequest,
  RegisterViewerResponse,
  ReminderResponse,
  ReportRequest,
  ReportResponse,
  SaveResponse,
  SeriesResponse,
  SignInWithAppleRequest,
  SignInWithAppleResponse,
  UpdateMeRequest,
} from './types';

/** A response from the API with a status outside 2xx. */
export class ApiError extends Error {
  constructor(
    readonly status: number,
    readonly body: unknown,
  ) {
    super(`Headcanon API responded ${status}`);
    this.name = 'ApiError';
  }
}

export function isUnauthorized(error: unknown): boolean {
  return error instanceof ApiError && error.status === 401;
}

type RequestOptions = { token?: string; body?: unknown };

/**
 * The Headcanon API, one function per endpoint. Endpoints that need a Viewer
 * take the bearer token first; screens reach them through `useViewerApi()`,
 * which supplies the token and re-registers on a 401.
 */
export function createApiClient({ baseUrl, fetch: send = fetch }: { baseUrl: string; fetch?: typeof fetch }) {
  async function request<T>(method: string, path: string, { token, body }: RequestOptions = {}): Promise<T> {
    const response = await send(`${baseUrl}/api/v1${path}`, {
      method,
      headers: {
        Accept: 'application/json',
        ...(body === undefined ? {} : { 'Content-Type': 'application/json' }),
        ...(token === undefined ? {} : { Authorization: `Bearer ${token}` }),
      },
      body: body === undefined ? undefined : JSON.stringify(body),
    });

    const json: unknown = response.status === 204 ? undefined : await response.json().catch(() => undefined);
    if (!response.ok) {
      throw new ApiError(response.status, json);
    }
    return json as T;
  }

  return {
    registerViewer: (body: RegisterViewerRequest) =>
      request<RegisterViewerResponse>('POST', '/viewers', { body }),

    getMe: (token: string) => request<MeResponse>('GET', '/me', { token }),

    updateMe: (token: string, body: UpdateMeRequest) =>
      request<MeResponse>('PATCH', '/me', { token, body }),

    /** Has the backend pull the Viewer's Plus from RevenueCat, right after a purchase or restore. */
    refreshPlus: (token: string) => request<RefreshPlusResponse>('POST', '/me/plus/refresh', { token }),

    getDiscover: (token: string) => request<DiscoverResponse>('GET', '/discover', { token }),

    getSeries: (token: string, slug: string) =>
      request<SeriesResponse>('GET', `/series/${encodeURIComponent(slug)}`, { token }),

    getFeed: (token: string, { from_episode }: FeedQuery = {}) =>
      request<FeedResponse>('GET', from_episode === undefined ? '/feed' : `/feed?from_episode=${from_episode}`, {
        token,
      }),

    /** Rejects with an `ApiError` of status 402 (body: `PaywallResponse`) for a Locked episode. */
    startPlayback: (token: string, episodeId: number, body: PlaybackRequest = {}) =>
      request<Playback>('POST', `/episodes/${episodeId}/playback`, { token, body }),

    saveProgress: (token: string, episodeId: number, body: ProgressRequest) =>
      request<void>('PUT', `/episodes/${episodeId}/progress`, { token, body }),

    getEpisodeVote: (token: string, episodeId: number) =>
      request<EpisodeVoteResponse>('GET', `/episodes/${episodeId}/vote`, { token }),

    /** Rejects with an `ApiError` of status 403 (no Episode access), 409 (already voted) or 422 (closed). */
    castBallot: (token: string, voteId: number, body: CastBallotRequest) =>
      request<CastBallotResponse>('POST', `/votes/${voteId}/ballots`, { token, body }),

    likeEpisode: (token: string, episodeId: number) =>
      request<LikeResponse>('PUT', `/episodes/${episodeId}/like`, { token }),

    unlikeEpisode: (token: string, episodeId: number) =>
      request<LikeResponse>('DELETE', `/episodes/${episodeId}/like`, { token }),

    saveToMyList: (token: string, seriesId: number) =>
      request<SaveResponse>('PUT', `/series/${seriesId}/save`, { token }),

    removeFromMyList: (token: string, seriesId: number) =>
      request<SaveResponse>('DELETE', `/series/${seriesId}/save`, { token }),

    getMyList: (token: string) => request<MyListResponse>('GET', '/my-list', { token }),

    getContinueWatching: (token: string) => request<ContinueWatchingResponse>('GET', '/continue-watching', { token }),

    removeFromContinueWatching: (token: string, seriesId: number) =>
      request<void>('DELETE', `/continue-watching/${seriesId}`, { token }),

    /** Rejects with an `ApiError` of status 422 (Apple didn't issue the token), 409 (signed in as another Apple ID) or 503. */
    signInWithApple: (token: string, body: SignInWithAppleRequest) =>
      request<SignInWithAppleResponse>('POST', '/auth/apple', { token, body }),

    signOut: (token: string) => request<void>('POST', '/auth/sign-out', { token }),

    deleteMe: (token: string) => request<void>('DELETE', '/me', { token }),

    /** Rejects with an `ApiError` of status 404 for an Episode nobody can see. */
    reportEpisode: (token: string, episodeId: number, body: ReportRequest) =>
      request<ReportResponse>('POST', `/episodes/${episodeId}/reports`, { token, body }),
    /** Answers `{reminded: false}` for a Live Series, which there is nothing to wait for. */
    setReminder: (token: string, seriesId: number) =>
      request<ReminderResponse>('PUT', `/series/${seriesId}/reminder`, { token }),

    removeReminder: (token: string, seriesId: number) =>
      request<ReminderResponse>('DELETE', `/series/${seriesId}/reminder`, { token }),

    registerPushToken: (token: string, body: PushTokenRequest) =>
      request<void>('PUT', '/push-tokens', { token, body }),
  };
}

export type ApiClient = ReturnType<typeof createApiClient>;

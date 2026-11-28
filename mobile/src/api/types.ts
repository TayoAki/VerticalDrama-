/**
 * The Headcanon API contract (`/api/v1`), mirrored from
 * `.scratch/headcanon/spec.md` → "API contract". Field names are the JSON
 * names (snake_case). Keep this file in step with the backend's API Resources.
 */

/** An ISO 8601 timestamp in UTC, e.g. "2026-12-08T12:00:00.000000Z". */
export type Timestamp = string;

export type Platform = 'ios' | 'android';

export type CutKind = 'anime' | 'real';

export type Trope =
  | 'enemies_to_lovers'
  | 'found_family'
  | 'love_triangle'
  | 'rivals_to_partners'
  | 'haunted_au'
  | 'crossover_what_if';

export type SeriesStatus = 'live' | 'coming_soon';

/** The ruling `EpisodeAccess` gives for this Viewer and Episode right now. */
export type EpisodeAccess = 'granted' | 'locked' | 'unavailable';

export type VoteStatus = 'open' | 'closed';

export type ReportReason =
  | 'intellectual_property'
  | 'looks_under_18'
  | 'adult_content'
  | 'not_for_me'
  | 'other';

// --- Shapes -------------------------------------------------------------------

export type Viewer = {
  id: string;
  preferred_cut: CutKind;
  has_plus: boolean;
  plus_expires_at: Timestamp | null;
  plus_will_renew: boolean;
  signed_in: boolean;
};

export type SeriesCard = {
  id: number;
  slug: string;
  title: string;
  world: string;
  trope: Trope;
  trope_label: string;
  status: SeriesStatus;
  drops_at: Timestamp | null;
  poster_url: string | null;
  episode_count: number;
  free_episode_count: number;
  saved: boolean;
  reminded: boolean;
};

export type SeriesDetail = SeriesCard & {
  synopsis: string;
  partner_name: string | null;
};

export type EpisodeSummary = {
  id: number;
  number: number;
  title: string;
  access: EpisodeAccess;
  progress_seconds: number;
  completed: boolean;
  /**
   * A Locked episode's frame, for the paywall to blur: a Bunny thumbnail whose
   * token opens that one file only. Null unless `access` is "locked".
   */
  frame_url: string | null;
};

export type FeedItem = {
  episode: EpisodeSummary;
  series: SeriesCard;
  episode_count: number;
  like_count: number;
  liked: boolean;
  share_url: string;
  poster_url: string | null;
  has_vote: boolean;
  /** This Episode resolves a Vote whose winning Option was the Viewer's pick: "You voted for this". */
  voted_for_this: boolean;
};

export type Paywall = {
  series_id: number;
  series_title: string;
  episode_number: number;
  remaining_episode_count: number;
};

export type VoteOption = {
  id: number;
  label: string;
  /** Present only once the Viewer has voted or the Vote is closed. */
  ballot_count?: number;
  /** Present only once the Viewer has voted or the Vote is closed. */
  percent?: number;
};

export type Vote = {
  id: number;
  question: string;
  status: VoteStatus;
  closes_at: Timestamp | null;
  options: VoteOption[];
  my_option_id: number | null;
  /** Present only once the Viewer has voted or the Vote is closed. */
  total_ballots?: number;
  winning_option_id: number | null;
  /** When the Series' next Episode drops, or null when none is scheduled. */
  next_episode_drops_at: Timestamp | null;
};

export type DiscoverSection = {
  trope: Trope;
  label: string;
  series: SeriesCard[];
};

export type ContinueWatchingItem = {
  series: SeriesCard;
  episode: EpisodeSummary;
  position_seconds: number;
};

// --- Requests and responses, by endpoint ----------------------------------------

/** POST /viewers (no auth) → 201 */
export type RegisterViewerRequest = { install_id: string; platform: Platform };
export type RegisterViewerResponse = { viewer: Viewer; token: string };

/** GET /me, PATCH /me */
export type MeResponse = { viewer: Viewer };
/** PATCH /me changes only the settings it names. */
export type UpdateMeRequest = { preferred_cut?: CutKind };

/** DELETE /me → 204: deletes the account (soft-deletes and anonymises the Viewer, revokes every token). */

/**
 * POST /auth/apple → 200 | 422 (a token Apple didn't issue) | 409 (signed in
 * with another Apple ID) | 503 (Apple unreachable). The Viewer is this phone's
 * own, or the one the Apple ID was already linked to, which it merged into.
 */
export type SignInWithAppleRequest = { identity_token: string; authorization_code?: string };
export type SignInWithAppleResponse = { viewer: Viewer; token: string };

/** POST /auth/sign-out → 204: revokes this phone's token. */

/** POST /me/plus/refresh */
export type RefreshPlusResponse = { viewer: Viewer };

/** GET /feed?from_episode={id} */
export type FeedQuery = { from_episode?: number };
export type FeedResponse = { items: FeedItem[] };

/** GET /discover */
export type DiscoverResponse = { sections: DiscoverSection[] };

/** GET /series/{slug} */
export type SeriesResponse = { series: SeriesDetail; episodes: EpisodeSummary[] };

/**
 * POST /episodes/{id}/playback → 200 Playback | 402 PaywallResponse | 404.
 * Without `cut`, the API plays the Viewer's preferred Cut (or the other one
 * when it isn't ready).
 */
export type PlaybackRequest = { cut?: CutKind };
export type Playback = {
  url: string;
  expires_at: Timestamp;
  cut: CutKind;
  available_cuts: CutKind[];
  cliffhanger_at_seconds: number;
  resume_at_seconds: number;
};
export type PaywallResponse = { paywall: Paywall };

/** PUT /episodes/{id}/progress → 204 */
export type ProgressRequest = { position_seconds: number; completed: boolean };

/** PUT|DELETE /episodes/{id}/like */
export type LikeResponse = { liked: boolean; like_count: number };

/** PUT|DELETE /series/{id}/save */
export type SaveResponse = { saved: boolean };

/** GET /my-list */
export type MyListResponse = { series: SeriesCard[] };

/** GET /continue-watching; DELETE /continue-watching/{series_id} → 204 */
export type ContinueWatchingResponse = { items: ContinueWatchingItem[] };

/** GET /episodes/{id}/vote */
export type EpisodeVoteResponse = { vote: Vote | null };

/** POST /votes/{id}/ballots → 201 | 403 no Episode access | 409 already voted | 422 closed */
export type CastBallotRequest = { option_id: number };
export type CastBallotResponse = { vote: Vote };

/** PUT|DELETE /series/{id}/reminder */
export type ReminderResponse = { reminded: boolean };

/** PUT /push-tokens → 204; DELETE /push-tokens/{token} → 204 */
export type PushTokenRequest = { token: string; platform: Platform };

/** POST /episodes/{id}/reports → 201 | 404 (an Episode nobody can see) */
export type ReportRequest = { reason: ReportReason; details?: string };
export type ReportStatus = 'open' | 'resolved' | 'dismissed';
export type Report = { id: number; episode_id: number; reason: ReportReason; details: string | null; status: ReportStatus };
export type ReportResponse = { report: Report };

/** The body of a 422 response. */
export type ValidationErrorBody = {
  message: string;
  errors: Record<string, string[]>;
};

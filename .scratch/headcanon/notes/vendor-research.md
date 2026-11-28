# Vendor research notes (Nov 2026)

Read from the vendors' docs. Algorithms are not yet checked against test vectors, so pin each one with a unit test against the vendor's reference code where possible.

## Laravel Cloud
- **Monorepo supported.** When creating the app, choose the `backend` directory. It becomes the root for builds, commands and background processes. API: `POST https://cloud.laravel.com/api/applications` with `root_directory` (set at creation only). CLI: `cloud ship --root-directory=backend` (`composer global require laravel/cloud-cli`). https://cloud.laravel.com/docs/monorepos
- **Build and deploy commands** are set in the dashboard (Environment Settings → Deployments) or via the API (`PATCH /environments/{id}`: `build_command`, `deploy_command`, `post_deploy_command`). There is no repo config file. Each command has a 15-minute timeout.
- **Workers:** infrastructure canvas → App/worker cluster → Background processes → New → Queue worker (N × `queue:work`). Each process runs on every replica.
- **Scheduler:** toggle "Scheduler" on the App cluster (runs `schedule:run` every minute). With more than one replica, use `onOneServer()`.
- **Postgres:** "Add database" → Laravel Serverless Postgres. It injects `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_USERNAME`, `DB_PASSWORD` and `DB_DATABASE`. For pgbouncer, point `DB_HOST` at the `-pooler` host.

## Bunny Stream: signed HLS (pull zone "Advanced" token authentication)
- Key: Pull Zone → Security → URL Token Authentication Key (`BUNNY_STREAM_TOKEN_KEY`).
- `message = signature_path + expires + signing_data`, where `signature_path` is `token_path` if set, otherwise the URL path. `signing_data` is the extra params (excluding `token` and `expires`) sorted alphabetically as raw `k=v` pairs joined by `&`, e.g. `token_path=/{guid}/`. The optional IP binding goes between expires and signing_data; we don't use it, since mobile IPs change.
- `token = "HS256-" + base64url_nopad(HMAC_SHA256(key=token_key, message))`.
- HLS must use the **path form**, so child playlists and segments inherit the token:
  `https://{cdn_host}/bcdn_token={token}&expires={exp}&token_path=%2F{guid}%2F/{guid}/playlist.m3u8`
- Directory tokens reject extra query params. If a player appends any, sign with `token_ignore_params=true` as well.
- Reference implementations: https://github.com/BunnyWay/BunnyCDN.TokenAuthentication (`php/url_signing.php`, `python3/token.py`). Docs: https://bunny.net/docs/cdn/security/token-authentication/advanced
- Thumbnail: `https://{cdn_host}/{guid}/thumbnail.jpg`. The `/{guid}/` directory token covers it too.
- Single-file token (fix pass): the reference code's query form with `is_directory = false` and no `path_allowed` signs `url_path + expires` only and returns `https://{cdn_host}/{guid}/thumbnail.jpg?token={token}&expires={exp}`. Bunny checks it against the requested path, so it opens that file and nothing else. Locked episodes' frames use it.

## Bunny Stream API
- Auth header: `AccessKey: {BUNNY_STREAM_API_KEY}`. Each library has its own key.
- Create: `POST https://video.bunnycdn.com/library/{libraryId}/videos` with `{"title"}` → `{guid, ...}`.
- Upload: `PUT https://video.bunnycdn.com/library/{libraryId}/videos/{guid}` with the raw binary as the body.
- TUS (optional, browser direct upload): `https://video.bunnycdn.com/tusupload`, with headers `AuthorizationSignature` = lowercase hex sha256(library_id + api_key + expiration + video_id), `AuthorizationExpire`, `LibraryId` and `VideoId`. Metadata `filetype` and `title` are required.
- **Webhook** body: `{VideoLibraryId, VideoGuid, Status, EventId, Timestamp, Reason?, IsLiveStreamWebhook}`. Status: 0 Queued, 1 Processing, 2 Encoding, **3 Finished**, **4 Resolution finished** (first playable resolution → treat as ready), **5 Failed**. Retries last about 4 hours, so dedupe by `EventId` and ignore events older than the stored one.
- **Webhooks are signed.** The headers are `X-BunnyStream-Signature-Version: v1`, `X-BunnyStream-Signature-Algorithm: hmac-sha256` and `X-BunnyStream-Signature`, which is the lowercase hex HMAC-SHA256 of the **raw body** keyed with the library's **Read-Only API key** (`BUNNY_STREAM_READONLY_API_KEY`). Compare in constant time. https://bunny.net/docs/stream/webhooks
- Gotcha: the Get Video API's `status` numbering is different (3 Transcoding, 4 Finished, 5 Error).

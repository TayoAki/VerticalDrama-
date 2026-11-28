# 07: Like, My List, Continue watching and sharing

**What to build:** The action rail's like (with count) and save buttons work, with a "Saved to My List · View" toast. A My List screen and a Continue watching row (Discover top, with remove) show saved and started Series. Share opens the native share sheet with the Episode's `share_url` and copy naming the exact Episode.

**Blocked by:** 04

**Status:** ready-for-agent

- [ ] `PUT|DELETE /episodes/{id}/like`, `PUT|DELETE /series/{id}/save`, `GET /my-list`, `GET /continue-watching`, `DELETE /continue-watching/{series_id}` per contract
- [ ] Mobile rail buttons with optimistic update and rollback on error; My List screen; Continue watching row; share sheet
- [ ] Tests: like count round-trip; saving appears in My List; removed Series leaves Continue watching; share message includes the Episode link

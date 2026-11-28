# 04: Anime | Real toggle and the episodes sheet

**What to build:** A segmented Anime | Real toggle at the top of the player switches to the other Cut at the same position, and the choice persists on the Viewer. The "eps" button on the action rail opens a half-height sheet with every Episode (free, locked, current highlighted). Tapping a Free episode jumps to it; tapping a Locked one routes to the paywall route (placeholder until 05).

**Blocked by:** 03

**Status:** ready-for-agent

- [ ] Playback respects `preferred_cut` and falls back to the other Cut when one isn't ready (`available_cuts` in response); `PATCH /me {preferred_cut}` persists
- [ ] Mobile toggle hidden when only one Cut exists; switching keeps position
- [ ] Episodes sheet using `GET /series/{slug}` data; jump-to-episode in the feed (`GET /feed?from_episode=`)
- [ ] Screen tests for switching Cut (position kept, preference saved) and jumping from the sheet

# 02: Catalogue: Staff publish a Series; Viewers browse Discover and open a Series page

**What to build:** Staff create Series (World, Trope, status, Drop date, Free episode count, poster, 18+ confirmation) and Episodes with Anime and Real Cuts backed by Bunny Stream (upload or paste an ID, with status updated by the Bunny webhook). Viewers see Discover grouped by Trope, Live before Coming soon, and can open a Series page with synopsis, fan-fiction notice and Episode list showing free and locked.

**Blocked by:** 01

**Status:** ready-for-agent

- [ ] Schema for series, episodes, cuts, partners (partner fields minimal here)
- [ ] `EpisodeAccess` domain module implementing the spec's rule (granted / locked / unavailable), used by the Episode list
- [ ] Bunny Stream integration (interface + HTTP adapter + fake): create video, upload, thumbnail URL, signed playlist URL (token auth with token_path), signed webhook → Cut status (status 3/4 = ready, 5 = failed, dedupe by EventId); adapter tested against fixture payloads and a signing example cross-checked with Bunny's reference code. See `notes/vendor-research.md`
- [ ] `GET /discover`, `GET /series/{slug}` per contract; `POST /webhooks/bunny`
- [ ] Filament: Series resource with Episodes relation manager and Cut upload/paste; 18+ confirmation required to publish; Livewire tests for publishing
- [ ] Seeder: the playbook slate (Miss Malfoid with 20 Episodes from the season table, plus 5 Coming soon Series)
- [ ] Mobile: Discover tab (sections by Trope, Live and Coming soon cards) and Series page with Episode list; screen tests with fake api

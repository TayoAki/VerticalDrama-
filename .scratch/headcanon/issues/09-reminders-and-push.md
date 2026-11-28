# 09: Coming soon reminders and push notifications

**What to build:** "Remind me" on Coming soon Series (Discover card and Series page) with confirmation and "Reminder set" state. The app asks for notification permission only after a Reminder or a Ballot, via a primer sheet first. When Staff switch a Series to Live, everyone with a Reminder gets a push; when an Episode that resolves a Vote Drops, its voters get "Your ending dropped".

**Blocked by:** 02, 06

**Status:** ready-for-agent

- [ ] `PUT|DELETE /series/{id}/reminder`, `PUT /push-tokens`, `DELETE /push-tokens/{token}`
- [ ] Expo push integration (adapter + fake); queued jobs for go-live and vote-resolved; scheduled command that detects Episode Drops whose Vote resolves; invalid tokens pruned from Expo receipts
- [ ] Filament: going Live dispatches the Reminder job (Livewire test asserts fake push received)
- [ ] Mobile `push` boundary; primer sheet then system prompt; "Not now" keeps the system prompt unused; tapping a push opens the Series or Episode
- [ ] Screen tests: reminder toggles; primer appears after first Reminder only; tapping notification routes correctly

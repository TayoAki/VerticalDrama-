# 11: Partners and the revenue report

**What to build:** Staff manage Partners (name, handle, revenue share) and assign them to Series. A CMS report shows, per Series and per Partner, Plus subscriptions started from that Series' paywall, revenue in USD from `plus_events`, and the Partner's share, for a chosen date range, with CSV export.

**Blocked by:** 05

**Status:** ready-for-agent

- [ ] Filament Partners resource; Series form Partner select
- [ ] Revenue report page (date range, per Series and per Partner totals, share amount, CSV export) reading `plus_events`
- [ ] Livewire test: given fixture `plus_events`, the report shows the expected totals and Partner share

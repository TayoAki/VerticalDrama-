# 05: Paywall at the Cliffhanger and Headcanon Plus

**What to build:** Reaching the Paywall point (feed swipe or episodes sheet) opens the paywall over the blurred frame: "EP 8 · The cliffhanger", remaining Episode count, one Plus plan at its localised weekly price, the checklist, "Unlock for {price} / week", "Cancel anytime · No coins", Restore, Terms and Privacy. Purchasing via RevenueCat unlocks immediately and plays episode 8. Closing returns to episode 7 with no discount. Settings gets a Subscription screen and Restore.

**Blocked by:** 03

**Status:** ready-for-agent

- [ ] RevenueCat integration: webhook endpoint (auth header, idempotent by event id, maps event types onto viewer plus fields, logs `plus_events` with `paywall_series_id` from subscriber attributes); REST refresh adapter + fake; `POST /me/plus/refresh`
- [ ] Access tests: a Viewer whose Plus expired is locked again; Plus unlocks Locked episodes of every Series
- [ ] Mobile `purchases` boundary (react-native-purchases adapter + fake): configure with Viewer UUID, set `paywall_series` attribute, current offering, purchase, restore, management URL
- [ ] Paywall modal per spec copy; purchase success → refresh → playback → play; cancel and failure states; restore with success/failure messages; Subscription screen (status, renew/end date, manage link)
- [ ] Screen tests: paywall at episode 8; purchase plays episode 8; cancel stays; restore success/failure; dismiss returns to episode 7

# 10: Sign in with Apple, Settings, fan-fiction notice, delete account and reports

**What to build:** Settings (subscription status, Restore, notifications, default Cut, help, Terms, Privacy, fan-fiction notice, sign in/out, delete account). Optional Sign in with Apple links the anonymous Viewer (merging into an existing linked Viewer). Delete account warns about store subscriptions. Viewers can report an Episode; Staff work a reports queue and can take an Episode down.

**Blocked by:** 05

**Status:** ready-for-agent

- [ ] Apple ID integration (JWKS verification adapter + fake); `POST /auth/apple` with merge rules; `DELETE /me`
- [ ] `POST /episodes/{id}/reports`; Filament Reports resource (filters, resolve, dismiss, take down → Episode becomes unavailable); Livewire test for take-down
- [ ] Mobile Settings screens, fan-fiction notice screen, sign-in sheet (expo-apple-authentication, iOS only), delete flow with warning, report sheet from the share/… menu
- [ ] Tests: sign-in merge keeps Plus and My List; deleted Viewer's token stops working; report reaches the queue; taken-down Episode returns 404 on playback

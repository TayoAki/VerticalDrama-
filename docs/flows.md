# Headcanon: app flows

Source: *Fan-Fiction Shows Playbook* (18 pages). Mobbin references were pulled on Nov 28, 2026.

## What the playbook asks the app to do

Headcanon is a vertical short-drama app (episodes run 45–90 s at 9:16, 20 episodes per series) built on fan fiction. The playbook copies three DramaWave decisions and adds one of its own (p. 17):

1. **It opens straight into an episode.** There is no onboarding.
2. **The paywall sits at the cliffhanger.** Episodes 1–7 are free and episode 8 locks. There is one price, $8.99/week, sold as "Cancel anytime · No coins" (p. 14).
3. **There is a catalogue of worlds.** Each series is filed under a trope and is either Live or Coming soon (p. 4).
4. **Fans vote on what happens next.** DramaWave doesn't have this (p. 3, 16).

Two more requirements come from the launch plan. Every episode has two versions, an **Anime | Real** toggle (p. 13). Growth comes from shorts and ads that are **web to app**: the click lands on the story first, then the install (p. 14–15).

> **About the references.** Mobbin has no short-drama apps. ReelShort, DramaBox and DramaWave all returned nothing. Every link below comes from a streaming, video, social or subscription app, so copy the structure, not the content. All links are iOS unless marked **WEB**.

---

## Flow list at a glance

| # | Flow | Group | When |
|---|---|---|---|
| 1 | Cold open into episode 1 | Watching | Launch |
| 2 | Vertical episode feed (For You) | Watching | Launch |
| 3 | Anime ⇄ Real toggle | Watching | Launch |
| 4 | Episode list and series page | Watching | Launch |
| 5 | Cliffhanger paywall at episode 8 | Money | Launch |
| 6 | Subscribe, then resume at episode 8 | Money | Launch |
| 7 | Restore purchases | Money | Launch |
| 8 | Manage or cancel subscription | Money | Launch |
| 9 | Vote on what happens next | Fan votes | Launch |
| 10 | Discover: worlds by trope | Discovery | Launch |
| 11 | Coming soon → Remind me | Discovery | Soon after |
| 12 | Save series and Continue watching | Watching | Soon after |
| 13 | Share an episode | Growth | Soon after |
| 14 | Web landing: watch to the cliffhanger, then continue in the app (**WEB**) | Growth | Launch |
| 15 | Deep link and deferred deep link into the same episode | Growth | Launch |
| 16 | Sign in (Apple / Google) | Account | Launch if votes need an account, otherwise soon after |
| 17 | Notification permission priming | Account | Soon after |
| 18 | Settings, legal and fan-fiction notice | Account | Launch |
| 19 | Delete account | Account | Launch if accounts exist |
| 20 | Report content (including IP) | Trust | Soon after |
| 21 | Episode publishing CMS (**WEB**, internal) | Internal | Launch |
| 22 | Vote authoring and results (internal) | Internal | Launch |
| 23 | Creator partner attribution and revenue split (internal) | Internal | Later |

"Launch" means the first release with about 20 episodes (p. 14). "Soon after" means it can ship in the next release without hurting the launch.

---

## Watching

### 1. Cold open into episode 1
- First launch plays episode 1 of the live series full-screen. There is no splash carousel, no interest picker and no sign-up.
- On first launch only, a swipe-up hint sits over the video that is already playing.
- Later launches resume where the viewer stopped.

**References**
- [Tubi, Scenes flow](https://mobbin.com/flows/d0e0c1de-6d13-4106-929c-9f71a25545c1?tab=screens): a dark overlay with a hand icon and "Swipe up to see more" over a clip that is already playing. Copy this: teach the gesture on top of the video, not on a separate screen.
- [DoorDash, swipe-up hint](https://mobbin.com/screens/1620f1d4-1d0b-400c-a588-32889d913642): a "Video 1 of 15" pill and a plain-text "Swipe up for more videos". This maps directly to "EP 1 of 20".
- [TikTok, "Swipe up to start watching"](https://mobbin.com/screens/51210231-d0bd-4f73-bf86-6c448a9a3bbd): a one-gesture lesson. Leave out the interest and language pickers that come before it in [the full flow](https://mobbin.com/flows/8bf35fec-5eec-4fea-85e0-49ca8b061a49?tab=screens).

### 2. Vertical episode feed (For You)
- Swipe up for the next episode. When an episode ends, the next one plays automatically, with a short countdown the viewer can cancel.
- Right rail: like (with count), save, **"20 eps"** episode list and share (with count) (p. 14).
- Bottom-left: series title, "EP 1 of 20 · Harry Potter fan fiction", and trope and world tags (Enemies to Lovers, Hogwarts, AU).
- Two tabs: **For You** and **Discover**.

**References**
- [TikTok, Watching videos](https://mobbin.com/flows/c7203035-45cc-4ed9-aeb7-73626b6f6b4d?tab=screens): rail order, count labels and a thin progress line above the tab bar.
- [Tubi, Scenes](https://mobbin.com/flows/d0e0c1de-6d13-4106-929c-9f71a25545c1?tab=screens): a bottom-left title block with genre tags and one main button in the rail. That button is where "20 eps" goes.
- [HBO Max, next episode countdown](https://mobbin.com/screens/9730414f-5671-4400-9b1d-a4dc1f56af1f): a countdown ring you can cancel for auto-advance. It's landscape here, so adapt it to a small pill in the vertical feed.

### 3. Anime ⇄ Real toggle
- A segmented **Anime | Real** control at the top of the player switches to the other cut of the same episode (p. 13–14).
- Playback stays at the same moment, and the choice sticks across episodes.

**References** (Mobbin has no two-cut toggle, so these are close analogs)
- [Instagram, Reels | Friends](https://mobbin.com/screens/5e74f9e6-4415-46bd-8967-3d12d7c6fa2f): two text tabs centred at the top of a vertical video. Copy where it sits and how heavy it looks.
- [SoundCloud, Discover | Following pill](https://mobbin.com/screens/2a2c29cb-f706-4c6f-9c4a-c5273f9b60f2): a pill control with a filled selected segment over full-bleed media.
- [Netflix, Audio & Subtitles](https://mobbin.com/flows/b0749af1-ca2c-4bef-92a4-a69024ffe17a?tab=screens): switches versions mid-playback and keeps the position.

### 4. Episode list and series page
- The "20 eps" button opens a half-height sheet over the player. Episodes 1–7 show as free, and 8–20 show a lock. The current episode is marked.
- Tapping a free episode jumps to it. Tapping a locked one opens the paywall (flow 5).
- The series page (from Discover) shows the poster, trope, synopsis, a fan-fiction label and the same episode list.

**References**
- [Facebook, Reels chapters sheet](https://mobbin.com/screens/bf44de7e-355b-4b57-8238-a196680281df): a half sheet over a vertical video with the current item tagged "Playing".
- [Google TV, series with locked episodes](https://mobbin.com/screens/c66450d0-109a-4fde-b914-26a099119d00): a play icon on available episodes and a lock on the rest.
- [DAZN, locked options over the player](https://mobbin.com/screens/4aac5381-eeb7-4d9b-9aa6-f0f5d617ab9f): an inline "Upgrade" chip on each locked row.
- [Tubi, All episodes](https://mobbin.com/flows/cd733170-078f-4b06-abca-82314ea7647b?tab=screens): jumping between episodes from the player, with "12m left" shown on the current one.

### 12. Save series and Continue watching
- The save button in the rail adds the series to My List and shows a toast with a "View" link.
- A Continue watching row shows the resume point for each series, and the viewer can remove items from it.

**References**
- [CapCut, Adding to favorites](https://mobbin.com/flows/02ebe543-02b1-462b-9790-c575c9f5d7a7?tab=screens): a save from the vertical feed with a "Added to Favorites · View" toast.
- [Paramount+, My list](https://mobbin.com/flows/934a0497-6ad1-4419-8b14-84c7bd40b659?tab=screens): a plain poster grid with Edit.
- [Tubi, Continue Watching sheet](https://mobbin.com/screens/24134765-fe83-420e-b1bf-6e9dcae6267b): the resume point, "S5 E2", Add to My List and Remove in one sheet.

---

## Money

### 5. Cliffhanger paywall at episode 8
- When the viewer swipes into episode 8, the paywall opens over the blurred episode frame. "EP 8 · The cliffhanger. Unlock the rest of Miss Malfoid. 13 more episodes, and you vote on what happens in every one." (p. 14)
- One plan card: **Headcanon Plus, $8.99 / week**, with the subline "Every episode · Anime + Real · Fan votes".
- Checklist: all 20 episodes with no coins; one price shown up front with no auto-unlock; switch Anime/Real anytime.
- The CTA reads **"Unlock for $8.99 / week"**, with "Cancel anytime · No coins" under it. Restore, Terms and Privacy links sit at the bottom.
- Closing the paywall goes back to episode 7's cliffhanger. It does not show a discount (see "Don't build" below).

**References**
- [Snapchat, Lens+ unlock sheet](https://mobbin.com/screens/88799770-402d-43a7-8c14-fac6a558b5dd): a half sheet over live content that names the exact locked item, with one plan row.
- [Co–Star, Buy an advance reading](https://mobbin.com/flows/1c5c5074-76df-48b0-9b39-b4465c309533): the content fades out at the lock and the remaining titles are greyed out. That's how to show "13 more episodes".
- [ABY Journal, weekly paywall](https://mobbin.com/screens/8def5919-b735-4889-a152-872888f1a485): the closest match to this stack (one weekly plan card, CTA, "Cancel anytime via the App Store", Terms · Privacy · Restore).
- [NGL, weekly-only paywall](https://mobbin.com/screens/75194d7f-e3e6-4135-878e-b238ff848b1d): the renewal price stated plainly under the CTA.
- [ChatGPT, Go upgrade](https://mobbin.com/screens/44631623-18ba-40ae-afbd-6436c459f7ae): the price inside the button label.

### 6. Subscribe, then resume at episode 8
- CTA → App Store confirmation sheet → the lock clears in place → episode 8 starts playing on its own.
- Handle cancel, failure and "pending" (Ask to Buy) without losing the viewer's place.

**References**
- [Finimize, Subscribing to plan](https://mobbin.com/flows/0509730d-ea18-4e5d-afd0-7d70e33742a4): the full native sequence, from App Store sheet to "You're all set".
- [Apple TV, Renting a movie](https://mobbin.com/flows/d2221580-b719-431b-b9e4-d65f4348b13f): the button spins and then turns into "Play" in place. Headcanon should go one step further and autoplay.
- [Prime Video, Renting a movie](https://mobbin.com/flows/5adafa90-c7ef-4d53-b49c-dc1d867a8d28): the viewer returns to the same content with Play as the main action.

### 7. Restore purchases
- A Restore link sits on the paywall, and a Restore row sits in Settings. Both have clear success and failure messages that show no raw error codes.

**References**
- [Unfold, Restoring purchases](https://mobbin.com/flows/f923aa22-812d-4384-ae9c-8d02b3c8df5c): a Settings row and a success sheet.
- [Bears Gratitude, Restoring purchases](https://mobbin.com/flows/4c41130e-97d8-48f9-a1ce-4ffd426f2108): explains when you would need to restore, with a loading state.
- [Dropbox, restore failure](https://mobbin.com/flows/4b7a7c29-4c80-46ed-ae50-cf60c3dc9d52): an example of what not to do (a raw error code).

### 8. Manage or cancel subscription
- The subscription screen shows plan, price, renewal or end date and "Billed through the App Store". A button opens Apple's manage-subscriptions sheet.
- After cancelling, it shows "Access until [date]" and a "Restart" button.

**References**
- [Prime Video, Cancelling subscription](https://mobbin.com/flows/cbb16ace-9e85-4cfa-a148-b4b0128ce927): end date, price, payment method and "Edit in the App Store".
- [Headway, Canceling a subscription](https://mobbin.com/flows/7c5eecb9-cf1c-4fca-ab27-fb0afcb91a8a): a minimal status table and an expired state.
- [Pillow, Canceling subscription](https://mobbin.com/flows/80a23e9d-b50b-4328-98a3-cb8b665ec0d0): a status card and a cancelled state with an access-until date. Skip its discount step.

> **Don't build:** exit offers, surprise discounts and coins. Mobbin has plenty ([QUITTR](https://mobbin.com/flows/3f64b702-3f3d-4720-b34d-8c751f6ad7a1), [Beside](https://mobbin.com/screens/6beb136d-47f6-4ded-bc0e-c9e4a6bc4ed0)), but they break the "one price, shown up front, no coins" promise that sets Headcanon apart from DramaWave's $19.99/week coin model (p. 2, 14).

---

## Fan votes

### 9. Vote on what happens next
- At the end of an episode, on the cliffhanger, a two-option card asks what happens next. Each option is written as a line of dialogue or an action.
- After voting, results appear in the same spot: percentages, the viewer's pick and the voter count, plus when the next episode drops.
- When the voted-on episode is published, voters get a notification and the episode says "You voted for this".
- The paywall lists fan votes as a Plus benefit (p. 14). Free viewers see the vote card with a lock that opens the paywall.

**References**
- [Commons, Voting in a poll](https://mobbin.com/flows/ff58af07-8a31-4d9a-9ff7-b200d8bb4f33?tab=screens): results fill in place, with a check on your pick and "396 people voted".
- [Yubo, "Would you rather"](https://mobbin.com/screens/bf25e0d1-7ac3-4747-aca0-e7cab1b850fb): two big option cards with % and counts. The best fit for a cliffhanger choice.
- [Google Arts & Culture, interactive story](https://mobbin.com/flows/a12c2f5b-22f1-496c-87fb-6281e44ea0c0?tab=screens): choices written in the character's voice.

*Gap: Mobbin has no vote placed on a video at the end of an episode. These are social, live and game polls, so adapt the card to sit over the frozen last frame.*

---

## Discovery

### 10. Discover: worlds by trope
- A catalogue of worlds, each filed under a trope: Enemies to lovers (Harry Potter, Live), Found family (Supernatural), Love triangle (The Vampire Diaries), Rivals to partners (Sherlock Holmes), Haunted AU (Insidious) and Crossover what-if (Marvel) (p. 4).
- Live and Coming soon series sit on the same tab. Tapping a Live series opens its series page (flow 4) or starts episode 1.

**References**
- [Prime Video, Browse by categories](https://mobbin.com/flows/fa6a7334-ef77-4235-bcbd-865ab20379cb?tab=screens): a grid of genre tiles that suits six trope tiles.
- [HBO Max, Browse by genre](https://mobbin.com/flows/7b3e5dfb-2dcb-47a6-88cc-369942b1605a?tab=screens): each genre page is built from curated rows.
- [Plex, Discover](https://mobbin.com/screens/5795eefb-4396-44e3-abf9-857604359971): genre chips above an "Upcoming" row with dates, putting Live and Coming soon on one screen.

### 11. Coming soon → Remind me
- A Coming soon series shows a "Remind me" bell. Tapping it shows a confirmation with the drop date, and the button changes to "Reminder set ✓".
- This is the natural moment to ask for notification permission (flow 17).

**References**
- [Netflix, Setting a reminder](https://mobbin.com/flows/1e896261-8dec-48a7-ae84-d59c06c9c839?tab=screens): "All set! We'll remind you…" with an exact countdown, and the button state changes.
- [Netflix, dated Coming Soon list](https://mobbin.com/flows/25ae56c1-5be3-44e5-b1e6-ccb410e0ee90?tab=screens): a release-calendar layout.
- [X, Space reminder](https://mobbin.com/screens/66754f54-2525-4944-925b-674f510d9cd9): "226 going", which shows how many fans are waiting, plus share right after setting the reminder.

---

## Growth

### 13. Share an episode
- The share button in the rail opens a sheet that names the exact episode ("Miss Malfoid · EP 3"). Options: copy link, Messages, Instagram, TikTok and More.
- The link opens that episode, either in the app or on the web landing page (flows 14–15).

**References**
- [TikTok, Sharing a video](https://mobbin.com/flows/054feb90-a77e-4af6-b001-3fe6f4ffd307?tab=screens): friends first, link second, in one sheet, with a "Copied" toast.
- [Plex, Share with Friends](https://mobbin.com/screens/5cb2e0de-d072-4630-8232-e04c66eec819): the sheet header names the episode, not just the series.
- [Netflix, link copied](https://mobbin.com/screens/5b5e6a63-2e09-4dac-8477-9743d414a845): a link preview card with "Copied. Share away!".

### 14. Web landing: watch to the cliffhanger, then continue in the app (WEB)
- Ad and short-link clicks open a mobile web page that plays the episode right away (p. 15: "the click lands on the story first, then the install").
- It stops on the cliffhanger with a **"Continue watching"** card showing the app icon, rating and one CTA. The CTA opens the app if it's installed and the App Store if not.
- On desktop, show a QR code.
- Fire Meta pixel and conversion events, since ads start once revenue passes $1,000 (p. 15).

**References**
- **WEB** [x.com, "See this post in the app"](https://mobbin.com/screens/342e5517-befe-4829-96b7-74c843dbec30): one CTA that names what you get. This is x.com seen inside the Google app's browser, so it's listed on Mobbin under "Google".
- **WEB** [bloomingdales.ae, "Continue to the App" sheet](https://mobbin.com/screens/185a91e0-cacc-4ed2-ad58-f5312b1e7282): app icon, rating, "Go to App" and "Stay on the Web". This is the layout for the Continue watching card. It's listed on Mobbin under "Tabby".
- **WEB** [Loom, "Continue watching on Loom Mobile App"](https://mobbin.com/screens/208932bc-b2f9-4671-ac57-67868cf2d47e): the banner sits on the player while the video keeps playing.
- **WEB** [VEED, app download section](https://mobbin.com/sites/sections/cb9fb3c1-3969-466a-a68f-5df8e84f1567): a phone mockup playing vertical video, with rating, QR code and App Store button.

### 15. Deep link and deferred deep link into the same episode
- Universal links (`/s/{series}/e/{episode}`) open that episode in the app.
- After a fresh install from the web landing or an ad, the first launch opens the **same episode at the same moment**, not episode 1. This is a deferred deep link and overrides flow 1.
- Ad attribution is passed through to the analytics and Meta SDKs.

*Gap: Mobbin has nothing showing an app opening from a link onto specific content, or a post-install launch landing on the same item. This flow is plumbing more than UI, so spec it from the link provider's docs.*

---

## Account and trust

### 16. Sign in (Apple / Google)
- Watching never needs an account. A sign-in sheet appears only when an action needs one (voting, or keeping a subscription across devices) and once, without blocking, after purchase.
- Buttons: Sign in with Apple, Google and email.

**References**
- [Reddit, "Create an account to continue"](https://mobbin.com/screens/df8584af-18ba-4a05-8368-ffa6206e4a18): a sheet that an action opens. Use this for "Sign in to vote".
- [Tubi, Adding an account](https://mobbin.com/flows/8dfa445d-803a-4c5c-8365-b953782a558e): a streaming-app tone with a one-line reassurance.
- [Riveo, Signing up](https://mobbin.com/flows/0713f34c-f879-4cce-bb3f-ade53e2914c9): the native Apple ID sheet, then back to Home already signed in.

### 17. Notification permission priming
- Don't ask on first launch. Ask in context: after "Remind me" (flow 11), after a vote ("Get told when your ending drops"), or after the first cliffhanger.
- Show a pre-permission card first, then the iOS prompt. "Not now" leaves the one-time system prompt unused.

**References**
- [Peacock, in-context primer](https://mobbin.com/screens/a0ed1481-92e5-4da1-8e36-833c962ed90b): a bottom card over Home with one specific promise ("new ep… drop").
- [Apple TV, lock-screen preview primer](https://mobbin.com/screens/dfb35f09-5705-4d68-be2f-6bae3e1927fa): shows the notification they'll actually get.
- [Twitch, primer then system prompt](https://mobbin.com/screens/a7ade93a-6b8c-4c5b-95d3-e6404d52cd74): "Remind me later" leaves the system prompt unused.

### 18. Settings, legal and fan-fiction notice
- Rows: subscription status ("Active via App Store, renews [date]") → flow 8; Restore (flow 7); notifications; default version (Anime/Real); help; Terms; Privacy; sign out; delete account.
- **Fan-fiction notice**: a short page and a label on each series saying these are fan works, unaffiliated with the rights holders, and every character is 18 or older (p. 4, 9, 18). It also says episodes are AI-generated.

**References**
- [MUBI GO, Settings](https://mobbin.com/screens/8cee47fd-53ef-4f28-b35c-a5bb3cd15e68): the subscription row says where billing happens and when it renews. It also has terms, log out and delete.
- [HBO Max, Privacy & Legal](https://mobbin.com/screens/9f25e2f1-891c-44e2-86cf-00f9cebbdfbb): how to lay out the legal links.

### 19. Delete account
- Apple requires this whenever accounts can be created. A warning explains that deleting the account doesn't cancel the App Store subscription and links to flow 8. Then confirm, and end on the signed-out screen.

**References**
- [Plex, Deleting account](https://mobbin.com/flows/e65a56cd-7c46-4f65-a484-fe67f34c1110?tab=screens): the App Store subscription warning and a "deleted successfully" end state.
- [Tubi, Deleting account](https://mobbin.com/flows/15567655-46f2-41c1-9407-b798c3e804da?tab=screens): a low-key but findable red "Delete My Account" row.

### 20. Report content (including IP)
- Report sits in the share sheet or the "…" menu. Reasons include intellectual property / I own this, a character who looks under 18, adult content, and "I don't want to see this".
- The flow ends on "Thanks for reporting". IP reports need to reach whoever handles takedowns quickly, since every series is a fan work of IP someone else owns (p. 18).

**References**
- [Meta AI, Reporting a video](https://mobbin.com/flows/3033da56-b56b-45f1-9b7d-56072a6bb70b?tab=screens): on an AI-generated vertical video, with IP and under-18 reasons.
- [CapCut, Reporting](https://mobbin.com/flows/f8bb4d5c-e5e3-43b4-ab34-0347ac4bbba2?tab=screens): Report inside the share sheet, a reason list, then a thank-you screen.
- [YouTube, Reporting](https://mobbin.com/flows/9b8da001-6425-4a10-b075-b6f902ea1ca1?tab=screens): a radio-list dialog with a separate link for copyright owners.

---

## Internal (not in the consumer app)

### 21. Episode publishing CMS (WEB)
- Create a series: world, trope tag, Live or Coming soon, drop date, poster and fan-fiction label.
- Upload each episode **twice**, once for Anime and once for Real (p. 13). Set the episode number, the free/locked flag (default: 1–7 free, 8+ locked), the subtitles and the cliffhanger timestamp (where the web landing stops).
- Schedule episode drops and tick an AI-generated disclosure box at publish time.

**References**
- **WEB** [Vimeo, Updating video details](https://mobbin.com/flows/31ccfd86-46b4-459b-88a0-05b0bb893ef5?tab=screens): title, rating, tags and copyright, plus an "Includes AI-generated content" checkbox.
- **WEB** [Patreon, Creating a video post](https://mobbin.com/flows/225df12d-79f1-40bc-9a4d-c8d04503aa8d?tab=screens): edit details while the upload runs, and a scheduled "Drop" toggle that maps to episode release.

### 22. Vote authoring and results (internal)
- Attach a two-option vote to an episode, set when it closes and see live counts. The winning option goes to the story-sheet and shot-list prompts for the next episode (p. 9, 12, 17).

*No Mobbin reference needed. It's a form and a results table inside the CMS.*

### 23. Creator partner attribution and revenue split (later)
- The partner deal (p. 16) means some series are made by outside fan-fiction pages: "you build the app, handle distribution and run ads; they make the episodes; split what it earns".
- Tag each series with a partner, report views, subscriptions started on that series' paywall and revenue per partner, and export for payouts.

---

## Open questions to settle before building

1. **Can free viewers vote?** The paywall sells votes as a Plus benefit. Votes on free episodes 1–7 could be a strong hook, but that would weaken the paywall copy.
2. **Is an account required to vote?** If yes, flows 16 and 19 move into launch. If votes can be tied to a device or App Store receipt, accounts can wait.
3. **Which deep-link provider handles the deferred link?** Flow 15 depends on it, as do the web landing's attribution and the Meta events.
4. **Does Anime/Real default per viewer or per series?** The playbook says "one toggle", so it most likely sticks per viewer across series.

# RevenueCat is the source of truth for Plus

The app buys Plus through RevenueCat (StoreKit and Play Billing underneath). The backend never validates receipts itself. It mirrors each Viewer's Plus status from RevenueCat webhooks, and refreshes from RevenueCat's REST API right after a purchase or restore, so episode 8 unlocks immediately instead of waiting for a webhook. The RevenueCat app user ID is the Viewer's UUID. The paywall sets a `paywall_series` subscriber attribute so revenue can be attributed to the Series (and its Partner) that sold the subscription.

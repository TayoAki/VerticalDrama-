/**
 * Buying Plus through RevenueCat (react-native-purchases), which runs the App
 * Store or Play purchase sheet. The RevenueCat app user id is the Viewer's id,
 * and RevenueCat, not the app, decides whether a Viewer has Plus (ADR 0003):
 * after a purchase or restore the app asks the backend to refresh the Viewer.
 * The real adapter is `createRevenueCatPurchases`; tests use `createFakePurchases`.
 */

/** The one Plus package in RevenueCat's current offering. */
export type PlusPackage = {
  identifier: string;
  /** The store's localised weekly price, e.g. "$8.99" or "£7.99". */
  priceString: string;
};

/** How a purchase ended. None of them carries the store's error text, which isn't for Viewers. */
export type PurchaseOutcome =
  | { status: 'purchased' }
  | { status: 'cancelled' }
  /** Waiting on someone else, e.g. a parent's Ask to Buy approval. */
  | { status: 'pending' }
  | { status: 'failed' };

export type RestoreOutcome = { status: 'restored'; hasPlus: boolean } | { status: 'failed' };

export type Purchases = {
  /** Identifies the Viewer to RevenueCat. Call it once the Viewer is known, before anything else. */
  configure(viewerId: string): void;
  /** Sets the `paywall_series` subscriber attribute: the Series whose paywall is selling Plus. */
  setPaywallSeries(seriesId: number): Promise<void>;
  /** The Plus package of the current offering, or null when the store has none to sell. */
  getPlusPackage(): Promise<PlusPackage | null>;
  /** Opens the store's purchase sheet for the package. */
  purchase(plus: PlusPackage): Promise<PurchaseOutcome>;
  /** Restores the store account's purchases to this Viewer; `hasPlus` says whether that included Plus. */
  restore(): Promise<RestoreOutcome>;
  /**
   * Moves the store account's purchases to this Viewer in RevenueCat without
   * any store prompt, after Sign in with Apple made this phone another Viewer.
   * RevenueCat's "Transfer to new App User ID" setting makes it a TRANSFER.
   */
  syncPurchases(): Promise<void>;
  /** The store's page for managing the subscription, or null when RevenueCat has none. */
  getManagementUrl(): Promise<string | null>;
};

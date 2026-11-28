/**
 * Buying Plus through RevenueCat (react-native-purchases). The RevenueCat app
 * user id is the Viewer's id (ADR 0003). Not implemented yet: ticket 05 adds the
 * adapter and its fake, and may refine this shape.
 */

/** The one Plus package from RevenueCat's current offering. */
export type PlusPackage = {
  identifier: string;
  /** The store's localised weekly price, e.g. "$8.99". */
  priceString: string;
};

export type PurchaseOutcome =
  | { status: 'purchased' }
  | { status: 'cancelled' }
  | { status: 'failed'; message: string };

export type RestoreOutcome =
  | { status: 'restored'; hasPlus: boolean }
  | { status: 'failed'; message: string };

export type Purchases = {
  configure(viewerId: string): Promise<void>;
  getPlusPackage(): Promise<PlusPackage | null>;
  /** Sets the `paywall_series` subscriber attribute, then opens the store sheet. */
  purchase(plus: PlusPackage, paywallSeriesId: number): Promise<PurchaseOutcome>;
  restore(): Promise<RestoreOutcome>;
  /** The store's manage-subscriptions page. */
  getManagementUrl(): Promise<string | null>;
};

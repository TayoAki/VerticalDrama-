import type { Timestamp } from '@/api/types';
import type { PlusPackage, PurchaseOutcome, Purchases, RestoreOutcome } from '@/boundaries/purchases';

/** One customer's Plus as RevenueCat records it. */
export type FakePlus = {
  expires_at: Timestamp;
  will_renew: boolean;
  /** Whether the entitlement is active now; false once it has expired. Defaults to true. */
  active?: boolean;
};

/** What a purchase in the fake store gives: a week of Plus that renews. */
export const PURCHASED_PLUS: FakePlus = { expires_at: '2026-12-08T12:00:00.000000Z', will_renew: true };

/**
 * RevenueCat's records, shared by the fake purchases (the app's SDK) and the
 * fake API (whose `refreshPlus` asks RevenueCat, as the backend does). Keyed
 * by app user id, which is the Viewer's id; the fake API's first Viewer is
 * `viewer-1`.
 */
export function createFakeRevenueCat(customers: Record<string, FakePlus> = {}) {
  const plus = new Map(Object.entries(customers));
  return {
    plusOf: (appUserId: string): FakePlus | null => plus.get(appUserId) ?? null,
    give(appUserId: string, granted: FakePlus) {
      plus.set(appUserId, granted);
    },
  };
}

export type FakeRevenueCat = ReturnType<typeof createFakeRevenueCat>;

/**
 * The store and RevenueCat's SDK. `purchase()` succeeds and records
 * `PURCHASED_PLUS` for the configured Viewer; `restore()` brings back the
 * store account's `ownedPlus`, if it has one. Every method is a jest.fn, so a
 * test can make one answer otherwise (`purchases.purchase.mockResolvedValueOnce({ status: 'cancelled' })`).
 * Like the SDK, it refuses to work until `configure` has named the Viewer.
 */
export function createFakePurchases({
  revenueCat = createFakeRevenueCat(),
  priceString = '$8.99',
  ownedPlus = null,
}: {
  revenueCat?: FakeRevenueCat;
  /** The store's localised weekly price. */
  priceString?: string;
  /** Plus this store account bought before, e.g. on another phone. */
  ownedPlus?: FakePlus | null;
} = {}) {
  let appUserId: string | null = null;
  const attributes: Record<string, string> = {};

  function configured(): string {
    if (appUserId === null) {
      throw new Error('Purchases used before configure().');
    }
    return appUserId;
  }

  return {
    configure: jest.fn((viewerId: string) => {
      appUserId = viewerId;
    }),
    setPaywallSeries: jest.fn(async (seriesId: number) => {
      configured();
      attributes.paywall_series = String(seriesId);
    }),
    getPlusPackage: jest.fn(async (): Promise<PlusPackage | null> => {
      configured();
      return { identifier: '$rc_weekly', priceString };
    }),
    purchase: jest.fn(async (_plus: PlusPackage): Promise<PurchaseOutcome> => {
      revenueCat.give(configured(), PURCHASED_PLUS);
      return { status: 'purchased' };
    }),
    restore: jest.fn(async (): Promise<RestoreOutcome> => {
      const viewerId = configured();
      if (ownedPlus) {
        revenueCat.give(viewerId, ownedPlus);
      }
      return { status: 'restored', hasPlus: ownedPlus !== null };
    }),
    /** Like a restore without the store's prompt: the store account's `ownedPlus` moves to the configured Viewer. */
    syncPurchases: jest.fn(async (): Promise<void> => {
      const viewerId = configured();
      if (ownedPlus) {
        revenueCat.give(viewerId, ownedPlus);
      }
    }),
    getManagementUrl: jest.fn(async (): Promise<string | null> => {
      configured();
      return 'https://apps.apple.com/account/subscriptions';
    }),

    /** The subscriber attributes set so far. */
    attributes,
  } satisfies Purchases & Record<string, unknown>;
}

export type FakePurchases = ReturnType<typeof createFakePurchases>;

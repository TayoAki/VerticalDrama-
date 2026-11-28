import RevenueCat, { isPurchasesError, PURCHASES_ERROR_CODE, type PurchasesPackage } from 'react-native-purchases';

import type { PlusPackage, PurchaseOutcome, Purchases } from './purchases';

/** The RevenueCat entitlement that is Plus (the backend's REVENUECAT_ENTITLEMENT_ID). */
const PLUS_ENTITLEMENT = 'plus';

/**
 * Purchases through RevenueCat's SDK, configured with this platform's public
 * SDK key (`EXPO_PUBLIC_REVENUECAT_IOS_KEY` or `_ANDROID_KEY`). Without a key,
 * as in local development, every call fails, so the paywall says Plus isn't
 * available instead of crashing.
 */
export function createRevenueCatPurchases({ apiKey }: { apiKey: string | undefined }): Purchases {
  let appUserId: string | null = null;
  // A switch to another Viewer (logIn) that calls after it must wait for, so they act as that Viewer.
  let switched: Promise<void> = Promise.resolve();
  // The SDK buys a package object, so keep the ones handed out by identifier.
  const packages = new Map<string, PurchasesPackage>();

  async function ensureConfigured() {
    if (!apiKey) {
      throw new Error('No RevenueCat SDK key. Set EXPO_PUBLIC_REVENUECAT_IOS_KEY and _ANDROID_KEY in mobile/.env.');
    }
    if (appUserId === null) {
      throw new Error('RevenueCat is configured once the Viewer is known.');
    }
    await switched;
  }

  return {
    configure(viewerId) {
      if (!apiKey || viewerId === appUserId) {
        return;
      }
      if (appUserId === null) {
        RevenueCat.configure({ apiKey, appUserID: viewerId });
      } else {
        // Another Viewer on this install (Sign in with Apple can merge into one).
        switched = RevenueCat.logIn(viewerId).then(
          () => {},
          () => {},
        );
      }
      appUserId = viewerId;
    },

    async setPaywallSeries(seriesId) {
      await ensureConfigured();
      // Synced to RevenueCat with the purchase, so its events carry it.
      await RevenueCat.setAttributes({ paywall_series: String(seriesId) });
    },

    async getPlusPackage(): Promise<PlusPackage | null> {
      await ensureConfigured();
      const { current } = await RevenueCat.getOfferings();
      const plus = current?.weekly ?? current?.availablePackages[0];
      if (!plus) {
        return null;
      }
      packages.set(plus.identifier, plus);
      return { identifier: plus.identifier, priceString: plus.product.priceString };
    },

    async purchase(plus): Promise<PurchaseOutcome> {
      await ensureConfigured();
      const offered = packages.get(plus.identifier);
      if (!offered) {
        return { status: 'failed' };
      }
      try {
        await RevenueCat.purchasePackage(offered);
        return { status: 'purchased' };
      } catch (error) {
        if (isPurchasesError(error) && error.code === PURCHASES_ERROR_CODE.PURCHASE_CANCELLED_ERROR) {
          return { status: 'cancelled' };
        }
        if (isPurchasesError(error) && error.code === PURCHASES_ERROR_CODE.PAYMENT_PENDING_ERROR) {
          return { status: 'pending' };
        }
        return { status: 'failed' };
      }
    },

    async restore() {
      await ensureConfigured();
      try {
        const customer = await RevenueCat.restorePurchases();
        return { status: 'restored', hasPlus: customer.entitlements.active[PLUS_ENTITLEMENT] !== undefined };
      } catch {
        return { status: 'failed' };
      }
    },

    async syncPurchases() {
      await ensureConfigured();
      await RevenueCat.syncPurchases();
    },

    async getManagementUrl() {
      await ensureConfigured();
      const customer = await RevenueCat.getCustomerInfo();
      return customer.managementURL;
    },
  };
}

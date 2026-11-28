import { useCallback, useEffect } from 'react';
import { Linking, Pressable, ScrollView, StyleSheet, Text, View } from 'react-native';

import type { Viewer } from '@/api/types';
import { usePurchases } from '@/boundaries/AppProviders';
import { LoadFailed, Loading } from '@/components/LoadStates';
import { useLoad } from '@/components/useLoad';
import { formatLongDate } from '@/plus/format';
import { STORE_NAME, STORE_SUBSCRIPTIONS_URL } from '@/plus/usePlus';
import { useSession } from '@/session/SessionProvider';
import { colors } from '@/theme';

import { RestoreRow } from './RestoreRow';

/**
 * The Subscription screen (flow 8): the Viewer's Plus as RevenueCat last told
 * the backend, its price, when it renews or ends, and the store's page to
 * manage or cancel it. Cancelling happens in the store; the app never offers
 * anything to stay (ADR 0004).
 */
export function SubscriptionScreen() {
  const { api, viewer, setViewer } = useSession();
  const me = useLoad(useCallback(() => api.getMe(), [api]));

  // The session's Viewer follows, so Settings and the feed see the same Plus.
  const loaded = me.state === 'ready' ? me.data.viewer : null;
  useEffect(() => {
    if (loaded) {
      setViewer(loaded);
    }
  }, [loaded, setViewer]);

  return (
    <ScrollView contentContainerStyle={styles.screen}>
      {me.state === 'loading' ? <Loading /> : null}
      {me.state === 'failed' ? (
        <LoadFailed title="Can't load your subscription" body="Check your connection and try again." onRetry={me.retry} />
      ) : null}
      {/* The session's copy, which a restore below updates. */}
      {me.state === 'ready' ? <Status viewer={viewer ?? me.data.viewer} /> : null}
      <RestoreRow />
    </ScrollView>
  );
}

function Status({ viewer }: { viewer: Viewer }) {
  if (!viewer.has_plus) {
    return (
      <View style={styles.card}>
        <Text style={styles.title}>
          {viewer.plus_expires_at
            ? `Your Plus ended on ${formatLongDate(viewer.plus_expires_at)}.`
            : 'You don’t have Headcanon Plus.'}
        </Text>
        <Text style={styles.detail}>Plus unlocks every episode of every Series. Subscribe from any Locked episode.</Text>
      </View>
    );
  }

  return <ActivePlus viewer={viewer} />;
}

function ActivePlus({ viewer }: { viewer: Viewer }) {
  const purchases = usePurchases();
  const plan = useLoad(useCallback(() => purchases.getPlusPackage(), [purchases]));
  const ends = viewer.plus_expires_at ? formatLongDate(viewer.plus_expires_at) : null;

  const manage = async () => {
    const url = await purchases.getManagementUrl().catch(() => null);
    await Linking.openURL(url ?? STORE_SUBSCRIPTIONS_URL);
  };

  return (
    <View style={styles.card}>
      <View style={styles.planRow}>
        <Text style={styles.title}>Headcanon Plus</Text>
        {plan.state === 'ready' && plan.data ? <Text style={styles.price}>{plan.data.priceString} / week</Text> : null}
      </View>
      {ends ? (
        <Text style={styles.detail}>{viewer.plus_will_renew ? `Renews on ${ends}` : `Access until ${ends}`}</Text>
      ) : null}
      <Text style={styles.detail}>Billed through {STORE_NAME}</Text>
      <Pressable
        role="button"
        accessibilityLabel={viewer.plus_will_renew ? 'Manage subscription' : 'Restart'}
        onPress={manage}
        style={({ pressed }) => [styles.button, pressed && styles.pressed]}
      >
        <Text style={styles.buttonLabel}>{viewer.plus_will_renew ? 'Manage subscription' : 'Restart'}</Text>
      </Pressable>
    </View>
  );
}

const styles = StyleSheet.create({
  screen: {
    gap: 16,
    padding: 16,
    backgroundColor: colors.background,
  },
  card: {
    gap: 8,
    padding: 18,
    borderRadius: 16,
    backgroundColor: colors.surface,
  },
  planRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'baseline',
    gap: 12,
  },
  title: {
    color: colors.text,
    fontSize: 18,
    fontWeight: '800',
  },
  price: {
    color: colors.text,
    fontSize: 16,
    fontWeight: '700',
  },
  detail: {
    color: colors.textMuted,
    fontSize: 15,
  },
  button: {
    marginTop: 8,
    alignItems: 'center',
    paddingVertical: 14,
    borderRadius: 999,
    borderWidth: 1,
    borderColor: colors.accent,
  },
  pressed: {
    opacity: 0.6,
  },
  buttonLabel: {
    color: colors.accent,
    fontSize: 16,
    fontWeight: '700',
  },
});

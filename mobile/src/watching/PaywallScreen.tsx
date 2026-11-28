import Ionicons from '@expo/vector-icons/Ionicons';
import { useLocalSearchParams, useRouter } from 'expo-router';
import { useCallback, useState } from 'react';
import { ActivityIndicator, Image, Linking, Pressable, ScrollView, StyleSheet, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';

import { useOfferSignIn } from '@/account/useOfferSignIn';
import type { EpisodeSummary, SeriesDetail } from '@/api/types';
import { usePurchases } from '@/boundaries/AppProviders';
import type { PlusPackage } from '@/boundaries/purchases';
import { LoadFailed, Loading } from '@/components/LoadStates';
import { useLoad } from '@/components/useLoad';
import { PRIVACY_URL, TERMS_URL } from '@/legal';
import { RESTORE_MESSAGES, useRefreshPlus, useRestorePurchases } from '@/plus/usePlus';
import type { ViewerApi } from '@/session/viewer-api';
import { useSession, useViewerApi } from '@/session/SessionProvider';
import { colors } from '@/theme';

import { feedAt } from './feedAt';

/** Where a purchase has got to. Each state but `idle` and the busy ones has a message. */
type Step = 'idle' | 'purchasing' | 'cancelled' | 'pending' | 'failed' | 'unlocking' | 'unlock-failed';

const MESSAGES: Partial<Record<Step, string>> = {
  cancelled: 'Purchase cancelled. You haven’t been charged.',
  pending: 'Your purchase is waiting for approval. Plus unlocks as soon as it’s approved.',
  failed: 'The purchase didn’t go through. Please try again.',
  'unlock-failed': 'You’re subscribed, but Plus didn’t unlock yet. Check your connection and try again.',
};

/** What the paywall says about the Locked episode it was opened for. */
type Context = {
  series: SeriesDetail;
  episode: EpisodeSummary;
  /** The Episodes from this one (included) to the latest that has dropped, as the backend's Paywall counts them. */
  remaining: number;
};

/**
 * Finds the Series by id (the paywall's route carries the id, which is what
 * RevenueCat attribution records), then its Episodes, for the Locked
 * episode's id and how many remain.
 */
async function loadContext(api: ViewerApi, seriesId: number, episodeNumber: number): Promise<Context | null> {
  const { sections } = await api.getDiscover();
  const card = sections.flatMap((section) => section.series).find((series) => series.id === seriesId);
  if (!card) {
    return null;
  }
  const { series, episodes } = await api.getSeries(card.slug);
  const episode = episodes.find((candidate) => candidate.number === episodeNumber);
  if (!episode) {
    return null;
  }
  return { series, episode, remaining: episodes.filter((candidate) => candidate.number >= episodeNumber).length };
}

/**
 * The paywall (flows 5–7), a modal at `/paywall?series_id=&episode_number=`
 * opened by a Locked episode in the feed, the episodes sheet or a Series page.
 * One plan, Headcanon Plus at the store's weekly price (ADR 0004), over the
 * Locked episode's frame blurred (`frame_url`, whose token opens that one
 * thumbnail only), or the Series poster when it has none.
 *
 * Buying it refreshes the Viewer's Plus and plays the Episode in For You,
 * with the sign-in sheet over it the first time (flow 16).
 * Closing it goes back to where the Viewer came from, with no other offer.
 */
export function PaywallScreen() {
  const params = useLocalSearchParams<{ series_id: string; episode_number: string }>();
  const seriesId = Number(params.series_id);
  const episodeNumber = Number(params.episode_number);
  const router = useRouter();
  const api = useViewerApi();
  const purchases = usePurchases();
  const viewerId = useSession().viewer?.id;
  const context = useLoad(
    useCallback(() => loadContext(api, seriesId, episodeNumber), [api, seriesId, episodeNumber]),
  );
  // RevenueCat is configured once the Viewer is known, which on a relaunch is when GET /me answers.
  const plan = useLoad(
    useCallback(
      () => (viewerId ? purchases.getPlusPackage() : new Promise<never>(() => {})),
      [purchases, viewerId],
    ),
  );

  const backdrop = context.state === 'ready' && context.data !== null ? backdropOf(context.data) : null;

  return (
    <View style={styles.screen}>
      {backdrop ? (
        <Image
          source={{ uri: backdrop.uri }}
          accessible
          role="img"
          accessibilityLabel={backdrop.label}
          style={StyleSheet.absoluteFill}
          resizeMode="cover"
          blurRadius={30}
        />
      ) : null}
      <View style={[StyleSheet.absoluteFill, styles.scrim]} />

      <SafeAreaView style={styles.safe}>
        <Pressable
          role="button"
          accessibilityLabel="Close"
          onPress={() => router.back()}
          hitSlop={12}
          style={styles.close}
        >
          <Ionicons name="close" size={28} color={colors.text} />
        </Pressable>

        {context.state === 'loading' ? <Loading /> : null}
        {context.state === 'failed' ? (
          <LoadFailed title="Can't load Headcanon Plus" body="Check your connection and try again." onRetry={context.retry} />
        ) : null}
        {context.state === 'ready' && context.data === null ? <LoadFailed title="This episode isn’t available." /> : null}
        {context.state === 'ready' && context.data !== null ? (
          <Offer
            context={context.data}
            plan={plan.state === 'ready' ? plan.data : plan.state}
            retryPlan={plan.state === 'failed' ? plan.retry : undefined}
          />
        ) : null}
      </SafeAreaView>
    </View>
  );
}

/** What the paywall blurs behind the offer: the Episode's frame, else the Series poster. */
function backdropOf({ series, episode }: Context): { uri: string; label: string } | null {
  if (episode.frame_url) {
    return { uri: episode.frame_url, label: `EP ${episode.number} frame` };
  }
  return series.poster_url ? { uri: series.poster_url, label: `${series.title} poster` } : null;
}

/**
 * The paywall's heading. At the Paywall point, the first Locked episode, it's
 * the season's biggest Cliffhanger; past it, the Episode's own title.
 */
function headingOf({ series, episode }: Context): string {
  return episode.number === series.free_episode_count + 1
    ? `EP ${episode.number} · The cliffhanger`
    : `EP ${episode.number} · ${episode.title}`;
}

function Offer({
  context,
  plan,
  retryPlan,
}: {
  context: Context;
  /** The package to buy, null when the store has none, or how loading it is going. */
  plan: PlusPackage | null | 'loading' | 'failed';
  retryPlan?: () => void;
}) {
  const { series, episode, remaining } = context;
  const router = useRouter();
  const purchases = usePurchases();
  const refreshPlus = useRefreshPlus();
  const offerSignIn = useOfferSignIn();
  const restore = useRestorePurchases();
  const [step, setStep] = useState<Step>('idle');
  // Whichever the Viewer tried last has its message shown.
  const [lastTried, setLastTried] = useState<'purchase' | 'restore'>('purchase');
  const busy = step === 'purchasing' || step === 'unlocking' || restore.state === 'restoring';
  const plus = typeof plan === 'object' ? plan : null;

  // Plays the Episode in For You, which reloads with the Viewer's new access.
  const watch = () => router.dismissTo(feedAt(episode.id));

  const unlock = async () => {
    setStep('unlocking');
    try {
      const viewer = await refreshPlus();
      if (viewer.has_plus) {
        watch();
        offerSignIn(viewer);
        return;
      }
    } catch {
      // Told below; the purchase itself went through.
    }
    setStep('unlock-failed');
  };

  const buy = async (offer: PlusPackage) => {
    setLastTried('purchase');
    setStep('purchasing');
    try {
      // Before the purchase, which syncs it, so RevenueCat's events name this Series.
      await purchases.setPaywallSeries(series.id).catch(() => {});
      const outcome = await purchases.purchase(offer);
      if (outcome.status === 'purchased') {
        await unlock();
      } else {
        setStep(outcome.status);
      }
    } catch {
      setStep('failed');
    }
  };

  const message =
    lastTried === 'restore'
      ? restore.state === 'idle' || restore.state === 'restoring'
        ? undefined
        : RESTORE_MESSAGES[restore.state]
      : MESSAGES[step];

  return (
    <ScrollView contentContainerStyle={styles.offer}>
      <View style={styles.pitch}>
        <Text role="heading" style={styles.heading}>
          {headingOf(context)}
        </Text>
        <Text style={styles.lead}>Unlock the rest of {series.title}.</Text>
        <Text style={styles.body}>
          {remaining === 1 ? '1 more episode' : `${remaining} more episodes`}, and you vote on what happens in every one.
        </Text>
      </View>

      <View style={styles.plan}>
        <View style={styles.planRow}>
          <Text style={styles.planName}>Headcanon Plus</Text>
          {plus ? <Text style={styles.planPrice}>{plus.priceString} / week</Text> : null}
        </View>
        <Text style={styles.planSubline}>Every episode · Anime + Real · Fan votes</Text>
      </View>

      <View style={styles.checklist}>
        {[`All ${series.episode_count} episodes, no coins`, 'One price up front, no auto-unlock', 'Switch Anime and Real anytime'].map(
          (line) => (
            <View key={line} style={styles.check}>
              <Ionicons name="checkmark-circle" size={20} color={colors.accent} />
              <Text style={styles.checkText}>{line}</Text>
            </View>
          ),
        )}
      </View>

      {message ? (
        <Text role="alert" style={styles.message}>
          {message}
        </Text>
      ) : null}

      {plan === 'loading' ? <ActivityIndicator color={colors.accent} accessibilityLabel="Loading" /> : null}
      {(plan === null || plan === 'failed') && restore.state !== 'restored' ? (
        <View style={styles.unavailable}>
          <Text style={styles.message}>Headcanon Plus isn’t available right now.</Text>
          {retryPlan ? <CallToAction label="Try again" onPress={retryPlan} /> : null}
        </View>
      ) : null}
      {restore.state === 'restored' ? <CallToAction label={`Watch EP ${episode.number}`} onPress={watch} /> : null}
      {plus && restore.state !== 'restored' ? (
        <CallToAction
          label={step === 'unlock-failed' ? 'Try again' : `Unlock for ${plus.priceString} / week`}
          busy={busy}
          onPress={() => (step === 'unlock-failed' ? unlock() : buy(plus))}
        />
      ) : null}
      <Text style={styles.terms}>Cancel anytime · No coins</Text>

      <View style={styles.footer}>
        <Pressable
          role="button"
          disabled={busy}
          onPress={() => {
            setLastTried('restore');
            restore.restore();
          }}
          hitSlop={8}
        >
          <Text style={styles.footerLink}>Restore</Text>
        </Pressable>
        <Text style={styles.footerDot}>·</Text>
        <Pressable role="link" onPress={() => Linking.openURL(TERMS_URL)} hitSlop={8}>
          <Text style={styles.footerLink}>Terms</Text>
        </Pressable>
        <Text style={styles.footerDot}>·</Text>
        <Pressable role="link" onPress={() => Linking.openURL(PRIVACY_URL)} hitSlop={8}>
          <Text style={styles.footerLink}>Privacy</Text>
        </Pressable>
      </View>
    </ScrollView>
  );
}

function CallToAction({ label, busy = false, onPress }: { label: string; busy?: boolean; onPress: () => void }) {
  return (
    <Pressable
      role="button"
      accessibilityLabel={label}
      aria-busy={busy}
      disabled={busy}
      onPress={onPress}
      style={({ pressed }) => [styles.cta, (pressed || busy) && styles.pressed]}
    >
      {busy ? <ActivityIndicator color={colors.onAccent} /> : <Text style={styles.ctaLabel}>{label}</Text>}
    </Pressable>
  );
}

const styles = StyleSheet.create({
  screen: {
    flex: 1,
    backgroundColor: colors.background,
  },
  scrim: {
    backgroundColor: 'rgba(0, 0, 0, 0.6)',
  },
  safe: {
    flex: 1,
  },
  close: {
    alignSelf: 'flex-end',
    margin: 16,
  },
  offer: {
    flexGrow: 1,
    justifyContent: 'flex-end',
    gap: 20,
    padding: 24,
  },
  pitch: {
    gap: 8,
  },
  heading: {
    color: colors.accent,
    fontSize: 15,
    fontWeight: '800',
    letterSpacing: 0.5,
    textTransform: 'uppercase',
  },
  lead: {
    color: colors.text,
    fontSize: 28,
    fontWeight: '800',
  },
  body: {
    color: colors.text,
    fontSize: 17,
  },
  plan: {
    gap: 6,
    padding: 18,
    borderRadius: 16,
    borderWidth: 2,
    borderColor: colors.accent,
    backgroundColor: 'rgba(20, 20, 20, 0.85)',
  },
  planRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'baseline',
    gap: 12,
  },
  planName: {
    color: colors.text,
    fontSize: 18,
    fontWeight: '800',
  },
  planPrice: {
    color: colors.text,
    fontSize: 18,
    fontWeight: '700',
  },
  planSubline: {
    color: colors.textMuted,
    fontSize: 14,
  },
  checklist: {
    gap: 10,
  },
  check: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
  },
  checkText: {
    color: colors.text,
    fontSize: 16,
  },
  message: {
    color: colors.text,
    fontSize: 15,
    textAlign: 'center',
  },
  unavailable: {
    gap: 12,
  },
  cta: {
    alignItems: 'center',
    justifyContent: 'center',
    minHeight: 56,
    borderRadius: 999,
    backgroundColor: colors.accent,
  },
  pressed: {
    opacity: 0.7,
  },
  ctaLabel: {
    color: colors.onAccent,
    fontSize: 18,
    fontWeight: '800',
  },
  terms: {
    marginTop: -8,
    color: colors.textMuted,
    fontSize: 14,
    textAlign: 'center',
  },
  footer: {
    flexDirection: 'row',
    justifyContent: 'center',
    gap: 10,
  },
  footerLink: {
    color: colors.textMuted,
    fontSize: 14,
    textDecorationLine: 'underline',
  },
  footerDot: {
    color: colors.textMuted,
    fontSize: 14,
  },
});

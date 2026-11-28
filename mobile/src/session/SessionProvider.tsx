import { randomUUID } from 'expo-crypto';
import { createContext, useCallback, useContext, useEffect, useMemo, useState, type ReactNode } from 'react';
import { ActivityIndicator, Platform, Pressable, StyleSheet, Text, View } from 'react-native';

import type { SignInWithAppleResponse, Viewer } from '@/api/types';
import { useApi, usePurchases, useStorage } from '@/boundaries/AppProviders';
import { colors } from '@/theme';

import { createViewerApi, type ViewerApi } from './viewer-api';
import { createViewerSession } from './viewer-session';

type Session = {
  /** The current Viewer, or null until GET /me answers on a relaunch. */
  viewer: Viewer | null;
  /** Replaces the current Viewer with a newer copy from the API, e.g. after POST /me/plus/refresh. */
  setViewer: (viewer: Viewer) => void;
  /** Makes this phone the Viewer Sign in with Apple answered with, under its new token. */
  switchViewer: (signedIn: SignInWithAppleResponse) => Promise<void>;
  /** Makes this phone a new anonymous Viewer: after signing out or deleting the account. */
  startOver: () => Promise<Viewer>;
  api: ViewerApi;
};

const SessionContext = createContext<Session | null>(null);

/**
 * Makes sure this install is a registered Viewer before rendering the app.
 * Screens below it read the Viewer with `useSession()` and call the API with
 * `useViewerApi()`.
 */
export function SessionProvider({ children }: { children: ReactNode }) {
  const api = useApi();
  const storage = useStorage();
  const purchases = usePurchases();
  const session = useMemo(
    () =>
      createViewerSession({
        api,
        storage,
        platform: Platform.OS === 'android' ? 'android' : 'ios',
        newInstallId: randomUUID,
      }),
    [api, storage],
  );
  const viewerApi = useMemo(() => createViewerApi(api, session), [api, session]);
  const [launch, setLaunch] = useState<'starting' | 'ready' | 'failed'>('starting');
  const [attempt, setAttempt] = useState(0);
  const [viewer, setCurrentViewer] = useState<Viewer | null>(null);

  // RevenueCat knows the Viewer by their id (ADR 0003), from the moment the app
  // does: before any screen below can ask it for the Plus offering.
  const setViewer = useCallback(
    (known: Viewer | null) => {
      if (known) {
        purchases.configure(known.id);
      }
      setCurrentViewer(known);
    },
    [purchases],
  );

  useEffect(() => {
    let cancelled = false;
    session.start().then(
      (registered) => {
        if (cancelled) {
          return;
        }
        setViewer(registered);
        setLaunch('ready');
        if (!registered) {
          // A relaunch shows the app straight away and loads the Viewer behind it.
          // Offline, the Viewer stays null and screens report their own errors.
          viewerApi.getMe().then(
            ({ viewer: current }) => {
              if (!cancelled) {
                setViewer(current);
              }
            },
            () => {},
          );
        }
      },
      () => {
        if (!cancelled) {
          setLaunch('failed');
        }
      },
    );
    return () => {
      cancelled = true;
    };
  }, [session, viewerApi, setViewer, attempt]);

  const switchViewer = useCallback(
    async ({ viewer: signedIn, token }: SignInWithAppleResponse) => {
      await session.adopt(token);
      setViewer(signedIn);
    },
    [session, setViewer],
  );
  const startOver = useCallback(async () => {
    const fresh = await session.startOver();
    setViewer(fresh);
    return fresh;
  }, [session, setViewer]);

  const value = useMemo(
    () => ({ viewer, setViewer, switchViewer, startOver, api: viewerApi }),
    [viewer, setViewer, switchViewer, startOver, viewerApi],
  );

  if (launch === 'failed') {
    return (
      <LaunchFailed
        onRetry={() => {
          setLaunch('starting');
          setAttempt((count) => count + 1);
        }}
      />
    );
  }

  if (launch === 'starting') {
    return (
      <View style={styles.launch}>
        <ActivityIndicator color={colors.accent} accessibilityLabel="Loading" />
      </View>
    );
  }

  return <SessionContext.Provider value={value}>{children}</SessionContext.Provider>;
}

export function useSession(): Session {
  const session = useContext(SessionContext);
  if (!session) {
    throw new Error('Render inside <SessionProvider>.');
  }
  return session;
}

/** The API as the current Viewer; see `createViewerApi`. */
export const useViewerApi = () => useSession().api;

function LaunchFailed({ onRetry }: { onRetry: () => void }) {
  return (
    <View style={styles.launch}>
      <Text role="heading" style={styles.title}>
        Can&apos;t reach Headcanon
      </Text>
      <Text style={styles.body}>Check your connection and try again.</Text>
      <Pressable role="button" onPress={onRetry} style={styles.button}>
        <Text style={styles.buttonLabel}>Try again</Text>
      </Pressable>
    </View>
  );
}

const styles = StyleSheet.create({
  launch: {
    flex: 1,
    alignItems: 'center',
    justifyContent: 'center',
    gap: 12,
    padding: 24,
    backgroundColor: colors.background,
  },
  title: {
    color: colors.text,
    fontSize: 22,
    fontWeight: '700',
  },
  body: {
    color: colors.textMuted,
    fontSize: 16,
    textAlign: 'center',
  },
  button: {
    marginTop: 8,
    paddingHorizontal: 28,
    paddingVertical: 14,
    borderRadius: 999,
    backgroundColor: colors.accent,
  },
  buttonLabel: {
    color: colors.onAccent,
    fontSize: 16,
    fontWeight: '700',
  },
});

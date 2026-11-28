import { randomUUID } from 'expo-crypto';
import { createContext, useContext, useEffect, useMemo, useState, type ReactNode } from 'react';
import { ActivityIndicator, Platform, Pressable, StyleSheet, Text, View } from 'react-native';

import type { Viewer } from '@/api/types';
import { useApi, useStorage } from '@/boundaries/AppProviders';
import { colors } from '@/theme';

import { createViewerApi, type ViewerApi } from './viewer-api';
import { createViewerSession } from './viewer-session';

type Session = {
  /** The current Viewer, or null until GET /me answers on a relaunch. */
  viewer: Viewer | null;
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
  const [viewer, setViewer] = useState<Viewer | null>(null);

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
  }, [session, viewerApi, attempt]);

  const value = useMemo(() => ({ viewer, api: viewerApi }), [viewer, viewerApi]);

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

function useSessionContext(): Session {
  const session = useContext(SessionContext);
  if (!session) {
    throw new Error('Render inside <SessionProvider>.');
  }
  return session;
}

export const useSession = () => useSessionContext();

/** The API as the current Viewer; see `createViewerApi`. */
export const useViewerApi = () => useSessionContext().api;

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

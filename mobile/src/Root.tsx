import { Stack, ThemeProvider } from 'expo-router';
import { StatusBar } from 'expo-status-bar';

import { AppProviders, type Boundaries } from '@/boundaries/AppProviders';
import { RemindersProvider } from '@/catalogue/Reminders';
import { PushNotifications } from '@/push/PushNotifications';
import { SessionProvider } from '@/session/SessionProvider';
import { colors, navigationTheme } from '@/theme';

/** A sheet that fits its content: the sign-in sheet and the episode's "More" sheet. */
const sheet = {
  presentation: 'formSheet',
  sheetAllowedDetents: 'fitToContents',
  sheetGrabberVisible: true,
  sheetCornerRadius: 20,
  contentStyle: { backgroundColor: colors.surface },
} as const;

/**
 * The app's root layout. `app/_layout.tsx` renders it with the real
 * boundaries; `test/render.tsx` renders it with fakes.
 */
export function Root({ boundaries }: { boundaries?: Partial<Boundaries> }) {
  return (
    <AppProviders overrides={boundaries}>
      <ThemeProvider value={navigationTheme}>
        <StatusBar style="light" />
        <SessionProvider>
          <RemindersProvider>
            <Stack screenOptions={{ headerShown: false, contentStyle: { backgroundColor: colors.background } }}>
              <Stack.Screen name="paywall" options={{ presentation: 'modal' }} />
              {/* An Episode link only looks its Episode up and moves on to For You, so it doesn't slide in. */}
              <Stack.Screen name="s/[slug]/e/[number]" options={{ animation: 'none' }} />
              {/* A tapped "Your ending dropped" goes on to For You the same way. */}
              <Stack.Screen name="episode/[id]" options={{ animation: 'none' }} />
              <Stack.Screen
                name="episodes"
                options={{
                  presentation: 'formSheet',
                  sheetAllowedDetents: [0.5, 1],
                  sheetGrabberVisible: true,
                  sheetCornerRadius: 20,
                  contentStyle: { backgroundColor: colors.surface },
                }}
              />
              <Stack.Screen name="sign-in" options={sheet} />
              <Stack.Screen name="more" options={sheet} />
              <Stack.Screen
                name="notification-primer"
                options={{
                  presentation: 'formSheet',
                  sheetAllowedDetents: [0.6],
                  sheetGrabberVisible: true,
                  sheetCornerRadius: 20,
                  contentStyle: { backgroundColor: colors.surface },
                }}
              />
            </Stack>
            <PushNotifications />
          </RemindersProvider>
        </SessionProvider>
      </ThemeProvider>
    </AppProviders>
  );
}

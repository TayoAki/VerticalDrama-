import type { ConfigContext, ExpoConfig } from 'expo/config';

/**
 * Headcanon's Expo app config.
 *
 * Store identifiers come from the environment, so a bundle id that's already
 * taken needs no code change. Expo CLI reads them from mobile/.env. EAS Build
 * reads them from the project's EAS environment variables, because EAS CLI
 * doesn't load .env files (see docs/deploy.md → Mobile builds).
 *
 * app.json stays as a near-empty file because EAS CLI can't edit this file but
 * can edit app.json: `eas init` writes `extra.eas.projectId` (and `owner`)
 * there, and it reaches this function as `config`.
 */

const DEFAULT_APP_ID = 'com.headcanon.app';

function fromEnv(name: string, fallback: string): string {
  const value = process.env[name]?.trim();
  return value ? value : fallback;
}

const iosBundleId = fromEnv('IOS_BUNDLE_ID', DEFAULT_APP_ID);
const androidPackage = fromEnv('ANDROID_PACKAGE', DEFAULT_APP_ID);

const ios: ExpoConfig['ios'] = {
  bundleIdentifier: iosBundleId,
  supportsTablet: false,
  config: {
    // The app only uses HTTPS and the OS keychain, which are exempt, so App
    // Store Connect doesn't ask about export compliance on every build.
    usesNonExemptEncryption: false,
  },
};

const android: ExpoConfig['android'] = {
  package: androidPackage,
  adaptiveIcon: {
    backgroundColor: '#000000',
    foregroundImage: './assets/android-icon-foreground.png',
    backgroundImage: './assets/android-icon-background.png',
    monochromeImage: './assets/android-icon-monochrome.png',
  },
  predictiveBackGestureEnabled: false,
};

export default ({ config }: ConfigContext): ExpoConfig => ({
  ...config,
  name: 'Headcanon',
  slug: 'headcanon',
  scheme: 'headcanon',
  version: '1.0.0',
  orientation: 'portrait',
  icon: './assets/icon.png',
  userInterfaceStyle: 'dark',
  backgroundColor: '#000000',
  ios,
  android,
  plugins: ['expo-router', 'expo-status-bar', 'expo-secure-store', 'expo-font', 'expo-asset', 'expo-video'],
  // Keeps extra.eas.projectId, which `eas init` writes to app.json.
  extra: { ...config.extra },
});

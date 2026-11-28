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

/**
 * The host of Headcanon links (https://{host}/s/{slug}/e/{number}), the host
 * part of the backend's APP_URL. The app claims those links on both platforms,
 * and the backend's /.well-known/apple-app-site-association and
 * /.well-known/assetlinks.json say it may. A build for localhost claims none.
 */
const linkHost = fromEnv('EXPO_PUBLIC_LINK_HOST', 'localhost');
const claimsLinks = linkHost !== 'localhost';

/**
 * The backend's app link host (APP_LINK_CTA_HOST), if it sets one: a second
 * domain with the same /s/* links and well-known files. The web landing page's
 * iPhone button links there, because Safari opens a universal link in the app
 * only when it points at another domain than the page's.
 */
const ctaHost = fromEnv('EXPO_PUBLIC_LINK_CTA_HOST', '');
const linkHosts = claimsLinks ? [linkHost, ...(ctaHost ? [ctaHost] : [])] : [];

/**
 * Meta's SDK, for the deferred app link that opens a fresh install from an ad
 * on the ad's Episode. Only builds with a Facebook App ID configure it. Meta
 * matches the install to the ad by the advertiser id and counts installs from
 * app events, so both are on: the store privacy answers must say so
 * (docs/deploy.md → Meta).
 */
const facebookAppId = fromEnv('EXPO_PUBLIC_FACEBOOK_APP_ID', '');
const facebookPlugin: NonNullable<ExpoConfig['plugins']> = facebookAppId
  ? [
      [
        'react-native-fbsdk-next',
        {
          appID: facebookAppId,
          clientToken: fromEnv('EXPO_PUBLIC_FACEBOOK_CLIENT_TOKEN', ''),
          displayName: 'Headcanon',
          scheme: `fb${facebookAppId}`,
          advertiserIDCollectionEnabled: true,
          autoLogAppEventsEnabled: true,
          isAutoInitEnabled: true,
        },
      ],
    ]
  : [];

/**
 * Firebase's google-services.json for the Android app, which Expo's push
 * service needs to reach Android devices through FCM. EAS builds get its path
 * from the `GOOGLE_SERVICES_JSON` file variable; for a local build, set it to
 * ./google-services.json in mobile/.env.local. Without it, Android builds run
 * but get no push token (docs/deploy.md → Push credentials).
 */
const googleServicesFile = fromEnv('GOOGLE_SERVICES_JSON', '');

const ios: ExpoConfig['ios'] = {
  bundleIdentifier: iosBundleId,
  supportsTablet: false,
  config: {
    // The app only uses HTTPS and the OS keychain, which are exempt, so App
    // Store Connect doesn't ask about export compliance on every build.
    usesNonExemptEncryption: false,
  },
  // Universal links: Episode links open the app (needs the Associated Domains capability).
  associatedDomains: claimsLinks ? linkHosts.map((host) => `applinks:${host}`) : undefined,
  // Sign in with Apple in Settings (the App ID needs the capability; EAS syncs it).
  usesAppleSignIn: true,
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
  googleServicesFile: googleServicesFile || undefined,
  // App links: Episode links open the app, verified against assetlinks.json.
  intentFilters: claimsLinks
    ? [
        {
          action: 'VIEW',
          autoVerify: true,
          data: linkHosts.map((host) => ({ scheme: 'https', host, pathPrefix: '/s/' })),
          category: ['BROWSABLE', 'DEFAULT'],
        },
      ]
    : undefined,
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
  plugins: [
    'expo-router',
    'expo-status-bar',
    'expo-secure-store',
    'expo-font',
    'expo-asset',
    'expo-video',
    // Pushes: the iOS push entitlement, and Android's default channel (the one the app creates).
    ['expo-notifications', { defaultChannel: 'default', color: '#F2C14E' }],
    'expo-apple-authentication',
    ...facebookPlugin,
  ],
  // Keeps extra.eas.projectId, which `eas init` writes to app.json.
  extra: { ...config.extra },
});

import * as SecureStore from 'expo-secure-store';

/** Every value the app keeps on the device. Add a key here before using it. */
export type StorageKey =
  | 'install_id'
  | 'viewer_token'
  | 'swipe_hint_seen'
  | 'deferred_link_checked'
  | 'notification_primer_shown'
  | 'sign_in_offered';

/** Small values that must survive relaunches. */
export type Storage = {
  getItem(key: StorageKey): Promise<string | null>;
  setItem(key: StorageKey, value: string): Promise<void>;
};

/** The device keychain (iOS) or keystore (Android), via expo-secure-store. */
export const secureStorage: Storage = {
  getItem: (key) => SecureStore.getItemAsync(key),
  setItem: (key, value) => SecureStore.setItemAsync(key, value),
};

/** A fake for tests: starts with `initial` and forgets everything when dropped. */
export function createMemoryStorage(initial: Partial<Record<StorageKey, string>> = {}): Storage {
  const values = new Map<StorageKey, string>(Object.entries(initial) as [StorageKey, string][]);
  return {
    getItem: async (key) => values.get(key) ?? null,
    setItem: async (key, value) => {
      values.set(key, value);
    },
  };
}

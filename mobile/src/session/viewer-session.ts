import { isUnauthorized, type ApiClient } from '@/api/client';
import type { Platform, RegisterViewerResponse, Viewer } from '@/api/types';
import type { Storage } from '@/boundaries/storage';

type Dependencies = {
  api: ApiClient;
  storage: Storage;
  platform: Platform;
  newInstallId: () => string;
};

/**
 * The anonymous Viewer this install is (ADR 0005), and its API token. The
 * first launch registers the install; later launches reuse the saved token;
 * a 401 registers the same install again, which returns the same Viewer with a
 * new token. Registration is single-flight: calls rejected together share one.
 */
export function createViewerSession({ api, storage, platform, newInstallId }: Dependencies) {
  let token: string | null = null;
  let registering: Promise<RegisterViewerResponse> | null = null;

  async function installId(): Promise<string> {
    const saved = await storage.getItem('install_id');
    if (saved) {
      return saved;
    }
    const created = newInstallId();
    await storage.setItem('install_id', created);
    return created;
  }

  async function registerInstall(): Promise<RegisterViewerResponse> {
    const registration = await api.registerViewer({ install_id: await installId(), platform });
    await storage.setItem('viewer_token', registration.token);
    token = registration.token;
    return registration;
  }

  /** Registers the install, or joins the registration already under way. */
  function register(): Promise<RegisterViewerResponse> {
    registering ??= registerInstall().finally(() => {
      registering = null;
    });
    return registering;
  }

  return {
    /**
     * Loads the saved token, or registers when there is none (first launch).
     * Resolves with the Viewer when it registered, and null when it reused a token.
     */
    async start(): Promise<Viewer | null> {
      token = await storage.getItem('viewer_token');
      return token ? null : (await register()).viewer;
    },

    /**
     * Uses a token the API issued for the Viewer this phone now is: after Sign
     * in with Apple, which may have merged it into another Viewer.
     */
    async adopt(issued: string): Promise<void> {
      await storage.setItem('viewer_token', issued);
      token = issued;
    },

    /**
     * Makes this phone a new anonymous Viewer, under a new install id, after
     * signing out or deleting the account. The old install id can belong to a
     * signed-in Viewer, so registering it again would sign the phone back in.
     */
    async startOver(): Promise<Viewer> {
      await storage.setItem('install_id', newInstallId());
      token = null;
      // Not `register()`: one under way would register the old install id.
      const starting = registerInstall().finally(() => {
        registering = null;
      });
      registering = starting;
      return (await starting).viewer;
    },

    /**
     * Calls the API as this Viewer. If the token is rejected, retries once with
     * a new one: the token another call already got in its place, or else one
     * from registering again.
     */
    async authorized<T>(call: (token: string) => Promise<T>): Promise<T> {
      const used = token ?? (await register()).token;
      try {
        return await call(used);
      } catch (error) {
        if (!isUnauthorized(error)) {
          throw error;
        }
        const replaced = token !== null && token !== used ? token : null;
        return call(replaced ?? (await register()).token);
      }
    },
  };
}

export type ViewerSession = ReturnType<typeof createViewerSession>;

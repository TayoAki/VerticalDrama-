/**
 * Headcanon's Terms and Privacy pages, which the paywall and Settings link to
 * (App Review checks them), and the Help page Settings opens. The backend
 * serves all three (backend/resources/views/legal/).
 */
const origin = process.env.EXPO_PUBLIC_API_URL ?? '';

export const TERMS_URL = `${origin}/terms`;
export const PRIVACY_URL = `${origin}/privacy`;
export const SUPPORT_URL = `${origin}/support`;

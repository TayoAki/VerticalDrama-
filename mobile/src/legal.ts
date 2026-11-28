/**
 * Headcanon's Terms and Privacy pages, which the paywall must link to for App
 * Review. They live on the backend's origin; ticket 10 adds the pages and the
 * Settings rows for them.
 */
const origin = process.env.EXPO_PUBLIC_API_URL ?? '';

export const TERMS_URL = `${origin}/terms`;
export const PRIVACY_URL = `${origin}/privacy`;

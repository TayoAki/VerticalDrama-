import { DarkTheme, type Theme } from 'expo-router';

/** Headcanon is dark only: a black canvas with the playbook's warm yellow for calls to action. */
export const colors = {
  background: '#000000',
  surface: '#141414',
  border: '#262626',
  text: '#FFFFFF',
  textMuted: '#A3A3A3',
  accent: '#F2C14E',
  onAccent: '#000000',
} as const;

export const navigationTheme: Theme = {
  ...DarkTheme,
  colors: {
    ...DarkTheme.colors,
    primary: colors.accent,
    background: colors.background,
    card: colors.background,
    text: colors.text,
    border: colors.border,
  },
};

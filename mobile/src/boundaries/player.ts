import type { ComponentType } from 'react';
import type { StyleProp, ViewStyle } from 'react-native';

/** A Cut's signed HLS playlist and where in it to start. */
export type PlayerSource = { url: string; startAtSeconds: number };

/**
 * Video playback. There is one player for the whole app, so only one Episode
 * plays at a time; the feed loads the active item into it. The real adapter is
 * `createExpoVideoPlayer` (expo-video); tests use `createFakePlayer`.
 */
export type Player = {
  /** Replaces whatever is loaded with `source`, paused at `startAtSeconds`. */
  load(source: PlayerSource): void;
  play(): void;
  pause(): void;
  /** The current position in seconds. */
  getPosition(): number;
  /** Calls `listener` with the position about four times a second while playing. Returns an unsubscribe function. */
  onTimeUpdate(listener: (seconds: number) => void): () => void;
  /** Calls `listener` when the loaded video plays to its end. Returns an unsubscribe function. */
  onEnd(listener: () => void): () => void;
  /** Shows the video. Mount one at a time: the active feed item's. */
  Surface: ComponentType<{ style?: StyleProp<ViewStyle> }>;
};

/**
 * Video playback (an expo-video wrapper). One active player at a time plays a
 * Cut's signed HLS URL. Not implemented yet: ticket 03 adds the adapter, its
 * fake and the view it renders into, and may refine this shape.
 */
export type Player = {
  load(source: { url: string; startAtSeconds: number }): void;
  play(): void;
  pause(): void;
  /** The current position in seconds. */
  getPosition(): number;
  /** Calls `listener` when the Episode ends. Returns an unsubscribe function. */
  onEnd(listener: () => void): () => void;
  /**
   * Calls `listener` once playback passes `atSeconds` (the Cliffhanger).
   * Returns an unsubscribe function.
   */
  onReach(atSeconds: number, listener: () => void): () => void;
};

let jumps = 0;

/**
 * Where to navigate to play an Episode in For You. Each call adds a fresh
 * `jump` param, so jumping to the Episode the feed was last opened at (when
 * `from_episode` already names it) still opens the feed there again.
 */
export function feedAt(episodeId: number) {
  jumps += 1;
  return { pathname: '/', params: { from_episode: String(episodeId), jump: String(jumps) } } as const;
}

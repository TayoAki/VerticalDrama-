import { createVideoPlayer, VideoView } from 'expo-video';
import type { StyleProp, ViewStyle } from 'react-native';

import type { Player } from './player';

/**
 * The app's one player, on expo-video: an HLS player that lives as long as the
 * app (so `createVideoPlayer`, which `useVideoPlayer` wraps for players tied to
 * one component), shown by a `VideoView` on the active feed page.
 */
export function createExpoVideoPlayer(): Player {
  const video = createVideoPlayer(null);
  // Four times a second, so the vote card stops the Episode within a quarter second of its Cliffhanger.
  video.timeUpdateEventInterval = 0.25;
  video.loop = false;

  // A seek before the new source has loaded can be lost, so it waits for the load.
  let startAt: number | null = null;
  video.addListener('sourceLoad', () => {
    if (startAt !== null && startAt > 0) {
      video.currentTime = startAt;
    }
    startAt = null;
  });

  function Surface({ style }: { style?: StyleProp<ViewStyle> }) {
    return <VideoView player={video} style={style} contentFit="cover" nativeControls={false} />;
  }

  return {
    load({ url, startAtSeconds }) {
      startAt = startAtSeconds;
      // Bunny's signed URLs carry the token in the path, so name the format.
      void video.replaceAsync({ uri: url, contentType: 'hls' });
    },
    play: () => video.play(),
    pause: () => video.pause(),
    getPosition: () => video.currentTime,
    onTimeUpdate(listener) {
      const subscription = video.addListener('timeUpdate', ({ currentTime }) => listener(currentTime));
      return () => subscription.remove();
    },
    onEnd(listener) {
      const subscription = video.addListener('playToEnd', listener);
      return () => subscription.remove();
    },
    Surface,
  };
}

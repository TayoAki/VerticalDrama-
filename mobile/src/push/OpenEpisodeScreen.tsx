import { useLocalSearchParams, useRouter } from 'expo-router';
import { useEffect } from 'react';
import { StyleSheet, View } from 'react-native';

import { Loading } from '@/components/LoadStates';
import { colors } from '@/theme';
import { feedAt } from '@/watching/feedAt';

/**
 * `/episode/{id}`, where a tapped "Your ending dropped" push goes: it opens
 * For You at that Episode straight away. A push can be tapped from anywhere,
 * and `dismissTo` only reaches For You from a screen over the tabs (from a tab
 * itself the tab navigator ignores it), so the push opens this screen first,
 * as an Episode link does (`/s/{slug}/e/{number}`).
 */
export function OpenEpisodeScreen() {
  const { id } = useLocalSearchParams<{ id: string }>();
  const router = useRouter();

  useEffect(() => {
    const episodeId = Number(id);
    router.dismissTo(Number.isInteger(episodeId) && episodeId > 0 ? feedAt(episodeId) : '/');
  }, [id, router]);

  return (
    <View style={styles.screen}>
      <Loading />
    </View>
  );
}

const styles = StyleSheet.create({
  screen: {
    flex: 1,
    backgroundColor: colors.background,
  },
});

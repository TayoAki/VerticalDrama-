import { Stack } from 'expo-router';
import { useCallback } from 'react';
import { FlatList, StyleSheet, Text, useWindowDimensions } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';

import { SeriesCardTile } from '@/catalogue/SeriesCardTile';
import { LoadFailed, Loading } from '@/components/LoadStates';
import { useLoad } from '@/components/useLoad';
import { useViewerApi } from '@/session/SessionProvider';
import { colors } from '@/theme';

const COLUMNS = 3;
const GUTTER = 16;
const GAP = 12;

/**
 * My List (flow 12): the Series the Viewer saved, most recently saved first,
 * as a plain poster grid. A poster opens its Series page.
 */
export function MyListScreen() {
  const api = useViewerApi();
  const list = useLoad(useCallback(() => api.getMyList(), [api]));
  const { width } = useWindowDimensions();
  const cardWidth = Math.floor((width - GUTTER * 2 - GAP * (COLUMNS - 1)) / COLUMNS);

  return (
    <SafeAreaView edges={['top', 'bottom']} style={styles.screen}>
      <Stack.Screen options={{ headerShown: true, title: '', headerTransparent: true, headerBackTitle: 'Back' }} />
      <Text role="heading" style={styles.heading}>
        My List
      </Text>
      {list.state === 'loading' ? <Loading /> : null}
      {list.state === 'failed' ? (
        <LoadFailed title="Can't load My List" body="Check your connection and try again." onRetry={list.retry} />
      ) : null}
      {list.state === 'ready' && list.data.series.length === 0 ? (
        <LoadFailed title="Nothing saved yet" body="Tap Save while you watch to keep a Series here." />
      ) : null}
      {list.state === 'ready' && list.data.series.length > 0 ? (
        <FlatList
          data={list.data.series}
          keyExtractor={(series) => String(series.id)}
          numColumns={COLUMNS}
          renderItem={({ item }) => <SeriesCardTile series={item} width={cardWidth} />}
          columnWrapperStyle={styles.row}
          contentContainerStyle={styles.grid}
        />
      ) : null}
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  screen: {
    flex: 1,
    backgroundColor: colors.background,
  },
  heading: {
    paddingHorizontal: GUTTER,
    paddingTop: 52,
    paddingBottom: 12,
    color: colors.text,
    fontSize: 28,
    fontWeight: '800',
  },
  grid: {
    paddingHorizontal: GUTTER,
    paddingBottom: 32,
    gap: 20,
  },
  row: {
    gap: GAP,
  },
});

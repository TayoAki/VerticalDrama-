import Ionicons from '@expo/vector-icons/Ionicons';
import { useRouter } from 'expo-router';
import { useCallback } from 'react';
import { Pressable, ScrollView, StyleSheet, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';

import type { DiscoverSection } from '@/api/types';
import { LoadFailed, Loading } from '@/components/LoadStates';
import { useLoad } from '@/components/useLoad';
import { useViewerApi } from '@/session/SessionProvider';
import { colors } from '@/theme';
import { ContinueWatchingRow } from '@/watching/ContinueWatchingRow';

import { SeriesCardTile } from './SeriesCardTile';

/**
 * Every World, filed by Trope (flow 10). Each Trope is a row of Series cards,
 * Live ones first, then Coming soon ones with their Drop date.
 */
export function DiscoverScreen() {
  const api = useViewerApi();
  const router = useRouter();
  const discover = useLoad(useCallback(() => api.getDiscover(), [api]));

  return (
    <SafeAreaView edges={['top']} style={styles.screen}>
      <View style={styles.header}>
        <Text role="heading" style={styles.heading}>
          Discover
        </Text>
        <View style={styles.headerActions}>
          <Pressable
            role="button"
            accessibilityLabel="My List"
            onPress={() => router.push('/my-list')}
            hitSlop={8}
            style={({ pressed }) => [styles.myList, pressed && styles.pressed]}
          >
            <Ionicons name="bookmark" size={18} color={colors.text} />
            <Text style={styles.myListLabel}>My List</Text>
          </Pressable>
          {/* Settings lives here: For You stays full-screen video, and there is no profile tab. */}
          <Pressable role="button" accessibilityLabel="Settings" onPress={() => router.push('/settings')} hitSlop={12}>
            <Ionicons name="settings-outline" size={24} color={colors.text} />
          </Pressable>
        </View>
      </View>
      {discover.state === 'loading' ? <Loading /> : null}
      {discover.state === 'failed' ? (
        <LoadFailed
          title="Can't load Discover"
          body="Check your connection and try again."
          onRetry={discover.retry}
        />
      ) : null}
      {discover.state === 'ready' ? <Sections sections={discover.data.sections} /> : null}
    </SafeAreaView>
  );
}

function Sections({ sections }: { sections: DiscoverSection[] }) {
  if (sections.length === 0) {
    return <LoadFailed title="New stories are on their way." />;
  }

  return (
    <ScrollView contentContainerStyle={styles.sections}>
      <ContinueWatchingRow />
      {sections.map((section) => (
        <View key={section.trope} style={styles.section}>
          <Text role="heading" style={styles.sectionHeading}>
            {section.label}
          </Text>
          <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.row}>
            {section.series.map((series) => (
              <SeriesCardTile key={series.id} series={series} />
            ))}
          </ScrollView>
        </View>
      ))}
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  screen: {
    flex: 1,
    backgroundColor: colors.background,
  },
  header: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingHorizontal: 16,
    paddingTop: 8,
    paddingBottom: 4,
  },
  heading: {
    color: colors.text,
    fontSize: 28,
    fontWeight: '800',
  },
  headerActions: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 16,
  },
  myList: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    paddingHorizontal: 12,
    paddingVertical: 7,
    borderRadius: 999,
    backgroundColor: colors.surface,
  },
  myListLabel: {
    color: colors.text,
    fontSize: 14,
    fontWeight: '700',
  },
  pressed: {
    opacity: 0.7,
  },
  sections: {
    paddingVertical: 12,
    gap: 28,
  },
  section: {
    gap: 12,
  },
  sectionHeading: {
    paddingHorizontal: 16,
    color: colors.text,
    fontSize: 19,
    fontWeight: '700',
  },
  row: {
    paddingHorizontal: 16,
    gap: 12,
  },
});

import { useCallback } from 'react';
import { ScrollView, StyleSheet, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';

import type { DiscoverSection } from '@/api/types';
import { LoadFailed, Loading } from '@/components/LoadStates';
import { useLoad } from '@/components/useLoad';
import { useViewerApi } from '@/session/SessionProvider';
import { colors } from '@/theme';

import { SeriesCardTile } from './SeriesCardTile';

/**
 * Every World, filed by Trope (flow 10). Each Trope is a row of Series cards,
 * Live ones first, then Coming soon ones with their Drop date.
 */
export function DiscoverScreen() {
  const api = useViewerApi();
  const discover = useLoad(useCallback(() => api.getDiscover(), [api]));

  return (
    <SafeAreaView edges={['top']} style={styles.screen}>
      <Text role="heading" style={styles.heading}>
        Discover
      </Text>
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
  heading: {
    paddingHorizontal: 16,
    paddingTop: 8,
    paddingBottom: 4,
    color: colors.text,
    fontSize: 28,
    fontWeight: '800',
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

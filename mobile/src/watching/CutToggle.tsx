import { Pressable, StyleSheet, Text, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

import type { CutKind } from '@/api/types';
import { colors } from '@/theme';

const LABEL: Record<CutKind, string> = { anime: 'Anime', real: 'Real' };

/**
 * The Anime | Real toggle at the top of the player (flow 3): a pill over the
 * video whose filled segment is the Cut playing. Each segment is a tab, so a
 * screen reader says which Cut is selected. It is hidden when the Episode has
 * only one Cut ready.
 */
export function CutToggle({
  cut,
  available,
  onSwitch,
}: {
  /** The Cut playing now. */
  cut: CutKind;
  /** The Cuts that can play, Anime before Real. */
  available: CutKind[];
  onSwitch: (cut: CutKind) => void;
}) {
  const insets = useSafeAreaInsets();
  if (available.length < 2) {
    return null;
  }

  return (
    <View role="tablist" accessibilityLabel="Cut" style={[styles.pill, { top: insets.top + 8 }]}>
      {available.map((kind) => {
        const selected = kind === cut;
        return (
          <Pressable
            key={kind}
            role="tab"
            aria-selected={selected}
            onPress={() => {
              if (!selected) {
                onSwitch(kind);
              }
            }}
            hitSlop={8}
            style={[styles.segment, selected && styles.selected]}
          >
            <Text style={[styles.label, selected && styles.selectedLabel]}>{LABEL[kind]}</Text>
          </Pressable>
        );
      })}
    </View>
  );
}

const styles = StyleSheet.create({
  pill: {
    position: 'absolute',
    alignSelf: 'center',
    flexDirection: 'row',
    padding: 3,
    borderRadius: 999,
    backgroundColor: 'rgba(0, 0, 0, 0.45)',
  },
  segment: {
    paddingHorizontal: 18,
    paddingVertical: 7,
    borderRadius: 999,
  },
  selected: {
    backgroundColor: colors.text,
  },
  label: {
    color: colors.text,
    fontSize: 15,
    fontWeight: '700',
    textShadowColor: 'rgba(0, 0, 0, 0.6)',
    textShadowOffset: { width: 0, height: 1 },
    textShadowRadius: 4,
  },
  selectedLabel: {
    color: colors.background,
    textShadowRadius: 0,
  },
});

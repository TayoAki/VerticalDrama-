import { useState } from 'react';
import { Pressable, StyleSheet, Text, View } from 'react-native';

import type { CutKind } from '@/api/types';
import { useSession } from '@/session/SessionProvider';
import { colors } from '@/theme';

import { settingsStyles } from './Row';

const CUTS: { kind: CutKind; label: string }[] = [
  { kind: 'anime', label: 'Anime' },
  { kind: 'real', label: 'Real' },
];

/**
 * The default Cut (flow 18's "default version"): the Cut every Episode starts
 * in. It saves with `PATCH /me`, and the session's Viewer follows, so the
 * feed plays it from the next Episode. The choice shows at once and goes back
 * if the save fails.
 */
export function DefaultCutRow() {
  const { api, viewer, setViewer } = useSession();
  const [choosing, setChoosing] = useState<CutKind | null>(null);
  const [failed, setFailed] = useState(false);
  const current = choosing ?? viewer?.preferred_cut ?? 'anime';

  const choose = async (kind: CutKind) => {
    if (kind === current) {
      return;
    }
    setChoosing(kind);
    setFailed(false);
    try {
      setViewer((await api.updateMe({ preferred_cut: kind })).viewer);
    } catch {
      setFailed(true);
    } finally {
      setChoosing(null);
    }
  };

  return (
    <View style={styles.wrap}>
      <View style={settingsStyles.row}>
        <View style={styles.text}>
          <Text style={settingsStyles.label}>Default Cut</Text>
          <Text style={styles.hint}>Every episode starts in it. Switch anytime on the player.</Text>
        </View>
        <View role="radiogroup" accessibilityLabel="Default Cut" style={styles.pill}>
          {CUTS.map(({ kind, label }) => {
            const checked = kind === current;
            return (
              <Pressable
                key={kind}
                role="radio"
                aria-checked={checked}
                accessibilityLabel={label}
                disabled={!viewer}
                onPress={() => choose(kind)}
                hitSlop={6}
                style={[styles.segment, checked && styles.checked]}
              >
                <Text style={[styles.segmentLabel, checked && styles.checkedLabel]}>{label}</Text>
              </Pressable>
            );
          })}
        </View>
      </View>
      {failed ? (
        <Text role="alert" style={styles.message}>
          Couldn’t save your default Cut. Check your connection and try again.
        </Text>
      ) : null}
    </View>
  );
}

const styles = StyleSheet.create({
  wrap: {
    gap: 6,
  },
  text: {
    flex: 1,
    gap: 2,
  },
  hint: {
    color: colors.textMuted,
    fontSize: 13,
  },
  pill: {
    flexDirection: 'row',
    padding: 3,
    borderRadius: 999,
    backgroundColor: colors.background,
  },
  segment: {
    paddingVertical: 6,
    paddingHorizontal: 12,
    borderRadius: 999,
  },
  checked: {
    backgroundColor: colors.accent,
  },
  segmentLabel: {
    color: colors.textMuted,
    fontSize: 14,
    fontWeight: '700',
  },
  checkedLabel: {
    color: colors.onAccent,
  },
  message: {
    paddingHorizontal: 4,
    color: colors.text,
    fontSize: 15,
  },
});

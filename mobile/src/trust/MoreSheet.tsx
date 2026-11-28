import Ionicons from '@expo/vector-icons/Ionicons';
import { useLocalSearchParams, useRouter } from 'expo-router';
import { useState } from 'react';
import { ActivityIndicator, Pressable, ScrollView, StyleSheet, Text, TextInput, View } from 'react-native';

import type { ReportReason } from '@/api/types';
import { useViewerApi } from '@/session/SessionProvider';
import { colors } from '@/theme';

/** The reasons, in flow 20's words. */
const REASONS: { reason: ReportReason; label: string }[] = [
  { reason: 'intellectual_property', label: 'Intellectual property · I own this' },
  { reason: 'looks_under_18', label: 'A character looks under 18' },
  { reason: 'adult_content', label: 'Adult content' },
  { reason: 'not_for_me', label: 'I don’t want to see this' },
  { reason: 'other', label: 'Something else' },
];

/**
 * The Episode's "More" (…) sheet, opened from the rail with
 * `/more?episode_id=&title=`. It holds Report episode (flow 20): a reason, optional
 * details, then "Thanks for reporting". Reports reach Staff's queue in the CMS.
 */
export function MoreSheet() {
  const router = useRouter();
  const { episode_id: episodeId, title } = useLocalSearchParams<{ episode_id: string; title: string }>();
  const [step, setStep] = useState<'menu' | 'report' | 'sent'>('menu');

  if (step === 'sent') {
    return (
      <View style={styles.sheet}>
        <Ionicons name="checkmark-circle" size={40} color={colors.accent} />
        <Text role="heading" style={styles.title}>
          Thanks for reporting
        </Text>
        <Text style={styles.body}>
          Our team reviews every report, and takes an episode down when it breaks our rules or someone’s rights.
        </Text>
        <Pressable
          role="button"
          accessibilityLabel="Done"
          onPress={() => router.back()}
          style={({ pressed }) => [styles.primary, pressed && styles.pressed]}
        >
          <Text style={styles.primaryLabel}>Done</Text>
        </Pressable>
      </View>
    );
  }

  if (step === 'report') {
    return <ReportForm episodeId={Number(episodeId)} title={title} onSent={() => setStep('sent')} />;
  }

  return (
    <View style={styles.sheet}>
      <Text style={styles.subtitle} numberOfLines={1}>
        {title}
      </Text>
      <Pressable
        role="button"
        accessibilityLabel="Report episode"
        onPress={() => setStep('report')}
        style={({ pressed }) => [styles.action, pressed && styles.pressed]}
      >
        <Ionicons name="flag-outline" size={22} color={colors.text} />
        <Text style={styles.actionLabel}>Report episode</Text>
      </Pressable>
      <Pressable role="button" onPress={() => router.back()} style={styles.secondary}>
        <Text style={styles.secondaryLabel}>Close</Text>
      </Pressable>
    </View>
  );
}

function ReportForm({ episodeId, title, onSent }: { episodeId: number; title: string; onSent: () => void }) {
  const api = useViewerApi();
  const [reason, setReason] = useState<ReportReason | null>(null);
  const [details, setDetails] = useState('');
  const [state, setState] = useState<'idle' | 'sending' | 'failed'>('idle');

  const send = async () => {
    if (!reason) {
      return;
    }
    setState('sending');
    try {
      const trimmed = details.trim();
      await api.reportEpisode(episodeId, trimmed ? { reason, details: trimmed } : { reason });
      onSent();
    } catch {
      setState('failed');
    }
  };

  return (
    <ScrollView contentContainerStyle={styles.sheet} keyboardShouldPersistTaps="handled">
      <Text role="heading" style={styles.title}>
        Report episode
      </Text>
      <Text style={styles.subtitle}>{title}</Text>
      <View role="radiogroup" accessibilityLabel="Why are you reporting it?" style={styles.reasons}>
        {REASONS.map(({ reason: option, label }) => {
          const checked = option === reason;
          return (
            <Pressable
              key={option}
              role="radio"
              aria-checked={checked}
              accessibilityLabel={label}
              onPress={() => setReason(option)}
              style={({ pressed }) => [styles.reason, pressed && styles.pressed]}
            >
              <Ionicons
                name={checked ? 'radio-button-on' : 'radio-button-off'}
                size={22}
                color={checked ? colors.accent : colors.textMuted}
              />
              <Text style={styles.reasonLabel}>{label}</Text>
            </Pressable>
          );
        })}
      </View>
      <TextInput
        accessibilityLabel="Details (optional)"
        placeholder="Details (optional)"
        placeholderTextColor={colors.textMuted}
        value={details}
        onChangeText={setDetails}
        maxLength={1000}
        multiline
        style={styles.details}
      />
      {reason === 'intellectual_property' ? (
        <Text style={styles.hint}>Rights holders: say what you own. The Help page in Settings has our email for claims.</Text>
      ) : null}
      {state === 'failed' ? (
        <Text role="alert" style={styles.error}>
          Your report didn’t send. Check your connection and try again.
        </Text>
      ) : null}
      <Pressable
        role="button"
        accessibilityLabel="Send report"
        disabled={!reason || state === 'sending'}
        aria-busy={state === 'sending'}
        onPress={send}
        style={({ pressed }) => [styles.primary, !reason && styles.disabled, pressed && styles.pressed]}
      >
        {state === 'sending' ? <ActivityIndicator color={colors.onAccent} /> : <Text style={styles.primaryLabel}>Send report</Text>}
      </Pressable>
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  sheet: {
    gap: 14,
    padding: 24,
    backgroundColor: colors.surface,
  },
  title: {
    color: colors.text,
    fontSize: 22,
    fontWeight: '800',
  },
  subtitle: {
    color: colors.textMuted,
    fontSize: 15,
  },
  body: {
    color: colors.textMuted,
    fontSize: 16,
    lineHeight: 22,
  },
  action: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
    paddingVertical: 14,
  },
  actionLabel: {
    color: colors.text,
    fontSize: 17,
    fontWeight: '600',
  },
  reasons: {
    gap: 2,
  },
  reason: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
    paddingVertical: 10,
  },
  reasonLabel: {
    flex: 1,
    color: colors.text,
    fontSize: 16,
  },
  details: {
    minHeight: 80,
    padding: 12,
    borderRadius: 12,
    borderWidth: StyleSheet.hairlineWidth,
    borderColor: colors.border,
    color: colors.text,
    fontSize: 15,
    textAlignVertical: 'top',
  },
  hint: {
    color: colors.textMuted,
    fontSize: 13,
  },
  error: {
    color: colors.text,
    fontSize: 15,
  },
  primary: {
    alignItems: 'center',
    marginTop: 4,
    paddingVertical: 15,
    borderRadius: 999,
    backgroundColor: colors.accent,
  },
  disabled: {
    opacity: 0.4,
  },
  pressed: {
    opacity: 0.6,
  },
  primaryLabel: {
    color: colors.onAccent,
    fontSize: 16,
    fontWeight: '700',
  },
  secondary: {
    alignItems: 'center',
    paddingVertical: 12,
  },
  secondaryLabel: {
    color: colors.textMuted,
    fontSize: 16,
    fontWeight: '600',
  },
});

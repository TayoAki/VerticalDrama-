import Ionicons from '@expo/vector-icons/Ionicons';
import { useState } from 'react';
import { Pressable, StyleSheet, Text, View } from 'react-native';

import type { SeriesCard } from '@/api/types';
import { useOfferNotifications } from '@/push/useOfferNotifications';
import { colors } from '@/theme';

import { formatDropDate } from './format';
import { useReminder } from './Reminders';

type Status = 'idle' | 'sending' | 'confirmed' | 'live' | 'failed';

/**
 * "Remind me" on a Coming soon Series (flow 11): a bell that sets a Reminder,
 * confirms it with the Drop date, and turns into "Reminder set ✓", which
 * removes it again. `compact` fits it under a Discover card.
 */
export function ReminderButton({
  series,
  compact = false,
}: {
  series: Pick<SeriesCard, 'id' | 'title' | 'drops_at' | 'reminded'>;
  compact?: boolean;
}) {
  const { reminded, set } = useReminder(series);
  const offerNotifications = useOfferNotifications();
  const [status, setStatus] = useState<Status>('idle');

  const press = () => {
    const wanted = !reminded;
    setStatus('sending');
    set(wanted).then(
      (now) => {
        setStatus(wanted ? (now ? 'confirmed' : 'live') : 'idle');
        if (wanted && now) {
          // A Reminder is only worth something with notifications on.
          offerNotifications({ reason: 'reminder', seriesTitle: series.title });
        }
      },
      () => setStatus('failed'),
    );
  };

  const note = {
    idle: null,
    sending: null,
    confirmed: series.drops_at
      ? `All set! It drops ${formatDropDate(series.drops_at)}, and we’ll tell you the moment it’s Live.`
      : 'All set! We’ll tell you the moment it’s Live.',
    live: 'It’s Live already.',
    failed: reminded ? 'Couldn’t remove the reminder. Try again.' : 'Couldn’t set the reminder. Try again.',
  }[status];

  return (
    <View style={[styles.reminder, compact && styles.compact]}>
      <Pressable
        role="button"
        accessibilityLabel={reminded ? 'Reminder set' : 'Remind me'}
        accessibilityState={{ busy: status === 'sending' }}
        disabled={status === 'sending'}
        onPress={press}
        style={({ pressed }) => [
          styles.button,
          compact && styles.buttonCompact,
          reminded && styles.buttonSet,
          pressed && styles.pressed,
        ]}
      >
        <Ionicons
          name={reminded ? 'checkmark' : 'notifications-outline'}
          size={compact ? 14 : 18}
          color={reminded ? colors.accent : colors.onAccent}
        />
        <Text style={[styles.label, compact && styles.labelCompact, reminded && styles.labelSet]}>
          {reminded ? 'Reminder set' : 'Remind me'}
        </Text>
      </Pressable>
      {note ? (
        <Text style={[styles.note, compact && styles.noteCompact]} accessibilityLiveRegion="polite">
          {note}
        </Text>
      ) : null}
    </View>
  );
}

const styles = StyleSheet.create({
  reminder: {
    alignSelf: 'stretch',
    alignItems: 'center',
    gap: 8,
  },
  compact: {
    alignItems: 'flex-start',
    gap: 4,
  },
  button: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
    paddingHorizontal: 22,
    paddingVertical: 12,
    borderRadius: 999,
    backgroundColor: colors.accent,
  },
  buttonCompact: {
    gap: 4,
    paddingHorizontal: 10,
    paddingVertical: 6,
  },
  buttonSet: {
    backgroundColor: colors.surface,
    borderWidth: 1,
    borderColor: colors.accent,
  },
  pressed: {
    opacity: 0.7,
  },
  label: {
    color: colors.onAccent,
    fontSize: 16,
    fontWeight: '700',
  },
  labelCompact: {
    fontSize: 12,
  },
  labelSet: {
    color: colors.accent,
  },
  note: {
    color: colors.textMuted,
    fontSize: 14,
    textAlign: 'center',
  },
  noteCompact: {
    fontSize: 11,
    textAlign: 'left',
  },
});

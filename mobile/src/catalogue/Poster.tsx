import { Image, StyleSheet, Text, View } from 'react-native';

import { colors } from '@/theme';

/** A Series poster at 2:3, or its title on a plain tile until Staff upload one. */
export function Poster({ title, url, width }: { title: string; url: string | null; width: number }) {
  const size = { width, height: Math.round((width * 3) / 2) };

  if (url) {
    return (
      <Image
        source={{ uri: url }}
        accessible
        role="img"
        accessibilityLabel={`${title} poster`}
        style={[styles.poster, size]}
        resizeMode="cover"
      />
    );
  }

  return (
    <View style={[styles.poster, styles.placeholder, size]}>
      <Text style={[styles.placeholderTitle, { fontSize: Math.max(14, width / 8) }]} numberOfLines={4}>
        {title}
      </Text>
    </View>
  );
}

const styles = StyleSheet.create({
  poster: {
    borderRadius: 10,
    backgroundColor: colors.surface,
  },
  placeholder: {
    alignItems: 'center',
    justifyContent: 'center',
    padding: 12,
    borderWidth: StyleSheet.hairlineWidth,
    borderColor: colors.border,
  },
  placeholderTitle: {
    color: colors.text,
    fontWeight: '800',
    textAlign: 'center',
  },
});

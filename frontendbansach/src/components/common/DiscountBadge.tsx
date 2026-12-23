import React from 'react';
import { StyleSheet, Text, View, type StyleProp, type ViewStyle } from 'react-native';

import { Palette, Radii, Typography } from '@/constants/theme';

interface DiscountBadgeProps {
  percent: number;
  style?: StyleProp<ViewStyle>;
  variant?: 'solid' | 'soft';
}

export function DiscountBadge({
  percent,
  style,
  variant = 'solid',
}: DiscountBadgeProps) {
  if (percent <= 0) return null;

  return (
    <View
      style={[
        styles.badge,
        variant === 'soft' ? styles.soft : styles.solid,
        style,
      ]}
    >
      <Text style={[styles.text, variant === 'soft' && styles.softText]}>
        -{percent}%
      </Text>
    </View>
  );
}

const styles = StyleSheet.create({
  badge: {
    paddingHorizontal: 7,
    paddingVertical: 3,
    borderRadius: Radii.sm,
    alignSelf: 'flex-start',
  },
  solid: {
    backgroundColor: Palette.primary,
  },
  soft: {
    backgroundColor: Palette.primaryLight,
  },
  text: {
    ...Typography.small,
    fontWeight: '700',
    color: Palette.white,
  },
  softText: {
    color: Palette.primary,
  },
});

import React from 'react';
import { Pressable, StyleSheet, Text, View } from 'react-native';
import { Minus, Plus } from 'lucide-react-native';

import { Palette, Radii, Typography } from '@/constants/theme';

interface QuantitySelectorProps {
  value: number;
  min?: number;
  max?: number;
  onChange: (next: number) => void;
  size?: 'sm' | 'md';
}

export function QuantitySelector({
  value,
  min = 1,
  max = 99,
  onChange,
  size = 'md',
}: QuantitySelectorProps) {
  const canDecrease = value > min;
  const canIncrease = value < max;
  const isSmall = size === 'sm';

  return (
    <View style={[styles.container, isSmall && styles.containerSm]}>
      <Pressable
        onPress={() => canDecrease && onChange(value - 1)}
        disabled={!canDecrease}
        hitSlop={6}
        accessibilityLabel="Giảm số lượng"
        style={({ pressed }) => [
          styles.btn,
          isSmall && styles.btnSm,
          !canDecrease && styles.btnDisabled,
          pressed && canDecrease && styles.btnPressed,
        ]}
      >
        <Minus size={isSmall ? 14 : 16} color={canDecrease ? Palette.textPrimary : Palette.textMuted} />
      </Pressable>

      <Text style={[styles.value, isSmall && styles.valueSm]}>{value}</Text>

      <Pressable
        onPress={() => canIncrease && onChange(value + 1)}
        disabled={!canIncrease}
        hitSlop={6}
        accessibilityLabel="Tăng số lượng"
        style={({ pressed }) => [
          styles.btn,
          isSmall && styles.btnSm,
          !canIncrease && styles.btnDisabled,
          pressed && canIncrease && styles.btnPressed,
        ]}
      >
        <Plus size={isSmall ? 14 : 16} color={canIncrease ? Palette.textPrimary : Palette.textMuted} />
      </Pressable>
    </View>
  );
}

const styles = StyleSheet.create({
  container: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: Palette.background,
    borderRadius: Radii.md,
    borderWidth: 1,
    borderColor: Palette.border,
    padding: 3,
    gap: 4,
  },
  containerSm: {
    borderRadius: Radii.sm,
    padding: 2,
  },
  btn: {
    width: 32,
    height: 32,
    borderRadius: Radii.sm,
    backgroundColor: Palette.surface,
    alignItems: 'center',
    justifyContent: 'center',
  },
  btnSm: {
    width: 26,
    height: 26,
  },
  btnPressed: {
    backgroundColor: Palette.primaryLight,
  },
  btnDisabled: {
    opacity: 0.45,
  },
  value: {
    minWidth: 28,
    textAlign: 'center',
    ...Typography.title,
    color: Palette.textPrimary,
  },
  valueSm: {
    minWidth: 22,
    fontSize: 13,
  },
});

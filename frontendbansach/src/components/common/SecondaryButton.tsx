import React from 'react';
import {
  ActivityIndicator,
  Pressable,
  StyleSheet,
  Text,
  type StyleProp,
  type TextStyle,
  type ViewStyle,
} from 'react-native';

import { Palette, Radii, Typography } from '@/constants/theme';

interface SecondaryButtonProps {
  title: string;
  onPress: () => void;
  loading?: boolean;
  disabled?: boolean;
  icon?: React.ReactNode;
  style?: StyleProp<ViewStyle>;
  textStyle?: StyleProp<TextStyle>;
  size?: 'md' | 'lg';
  variant?: 'outline' | 'soft';
}

export function SecondaryButton({
  title,
  onPress,
  loading = false,
  disabled = false,
  icon,
  style,
  textStyle,
  size = 'lg',
  variant = 'outline',
}: SecondaryButtonProps) {
  const isDisabled = disabled || loading;

  return (
    <Pressable
      onPress={onPress}
      disabled={isDisabled}
      accessibilityRole="button"
      accessibilityLabel={title}
      style={({ pressed }) => [
        styles.button,
        variant === 'soft' ? styles.soft : styles.outline,
        size === 'md' ? styles.md : styles.lg,
        isDisabled && styles.disabled,
        pressed && !isDisabled && styles.pressed,
        style,
      ]}
    >
      {loading ? (
        <ActivityIndicator size="small" color={Palette.primary} />
      ) : (
        <>
          {icon}
          <Text style={[styles.text, size === 'md' && styles.textMd, textStyle]}>
            {title}
          </Text>
        </>
      )}
    </Pressable>
  );
}

const styles = StyleSheet.create({
  button: {
    borderRadius: Radii.lg,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
  },
  outline: {
    backgroundColor: Palette.surface,
    borderWidth: 1.2,
    borderColor: Palette.primary,
  },
  soft: {
    backgroundColor: Palette.primaryLight,
  },
  lg: {
    height: 52,
    paddingHorizontal: 20,
  },
  md: {
    height: 42,
    paddingHorizontal: 16,
  },
  pressed: {
    opacity: 0.85,
    transform: [{ scale: 0.985 }],
  },
  disabled: {
    opacity: 0.5,
  },
  text: {
    color: Palette.primary,
    ...Typography.title,
    fontWeight: '600',
  },
  textMd: {
    fontSize: 14,
  },
});

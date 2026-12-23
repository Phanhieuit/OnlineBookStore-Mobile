import React, { useEffect } from 'react';
import { Animated, StyleSheet, Text, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { AlertCircle, CheckCircle2 } from 'lucide-react-native';
import { create } from 'zustand';

import { Palette, Radii, Shadows, Typography } from '@/constants/theme';

interface ToastState {
  visible: boolean;
  message: string;
  type: 'success' | 'error';
  show: (message: string, type?: 'success' | 'error') => void;
  hide: () => void;
}

export const useToastStore = create<ToastState>((set) => ({
  visible: false,
  message: '',
  type: 'success',
  show: (message, type = 'success') => set({ visible: true, message, type }),
  hide: () => set({ visible: false }),
}));

export function showToast(message: string, type: 'success' | 'error' = 'success') {
  useToastStore.getState().show(message, type);
}

export function ToastHost() {
  const { visible, message, type, hide } = useToastStore();
  const insets = useSafeAreaInsets();
  const [opacity] = React.useState(() => new Animated.Value(0));
  const [translateY] = React.useState(() => new Animated.Value(-16));

  useEffect(() => {
    if (!visible) return;

    Animated.parallel([
      Animated.timing(opacity, {
        toValue: 1,
        duration: 200,
        useNativeDriver: true,
      }),
      Animated.spring(translateY, {
        toValue: 0,
        useNativeDriver: true,
        speed: 18,
      }),
    ]).start();

    const timer = setTimeout(() => {
      Animated.timing(opacity, {
        toValue: 0,
        duration: 180,
        useNativeDriver: true,
      }).start(() => hide());
    }, 2400);

    return () => clearTimeout(timer);
  }, [visible, message, hide, opacity, translateY]);

  if (!visible) return null;

  const isError = type === 'error';

  return (
    <Animated.View
      pointerEvents="none"
      style={[
        styles.wrapper,
        {
          top: Math.max(insets.top + 8, 18),
          opacity,
          transform: [{ translateY }],
        },
      ]}
    >
      <View style={[styles.toast, isError && styles.toastError]}>
        {isError ? (
          <AlertCircle size={18} color={Palette.white} />
        ) : (
          <CheckCircle2 size={18} color={Palette.white} />
        )}
        <Text numberOfLines={2} style={styles.text}>
          {message}
        </Text>
      </View>
    </Animated.View>
  );
}

const styles = StyleSheet.create({
  wrapper: {
    position: 'absolute',
    left: 16,
    right: 16,
    zIndex: 9999,
    alignItems: 'center',
  },
  toast: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
    backgroundColor: Palette.textPrimary,
    paddingHorizontal: 16,
    paddingVertical: 12,
    borderRadius: Radii.xl,
    maxWidth: 420,
    ...Shadows.floating,
  },
  toastError: {
    backgroundColor: Palette.error,
  },
  text: {
    flexShrink: 1,
    ...Typography.bodyMedium,
    color: Palette.white,
    fontSize: 13,
  },
});

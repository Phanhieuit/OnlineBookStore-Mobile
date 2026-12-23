import React from 'react';
import { StyleSheet, Text, View, type StyleProp, type ViewStyle } from 'react-native';
import { WifiOff } from 'lucide-react-native';

import { Palette, Radii, Typography } from '@/constants/theme';
import { PrimaryButton } from './PrimaryButton';

interface ErrorStateProps {
  title?: string;
  message?: string;
  onRetry?: () => void;
  style?: StyleProp<ViewStyle>;
}

export function ErrorState({
  title = 'Đã có sự cố xảy ra',
  message = 'Không thể tải dữ liệu lúc này. Vui lòng kiểm tra kết nối và thử lại.',
  onRetry,
  style,
}: ErrorStateProps) {
  return (
    <View style={[styles.container, style]}>
      <View style={styles.iconWrap}>
        <WifiOff size={32} color={Palette.error} strokeWidth={1.7} />
      </View>
      <Text style={styles.title}>{title}</Text>
      <Text style={styles.message}>{message}</Text>
      {onRetry ? (
        <PrimaryButton
          title="Thử lại"
          onPress={onRetry}
          size="md"
          style={styles.button}
        />
      ) : null}
    </View>
  );
}

const styles = StyleSheet.create({
  container: {
    alignItems: 'center',
    justifyContent: 'center',
    paddingHorizontal: 28,
    paddingVertical: 44,
    gap: 10,
  },
  iconWrap: {
    width: 72,
    height: 72,
    borderRadius: Radii.pill,
    backgroundColor: Palette.errorLight,
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: 4,
  },
  title: {
    ...Typography.h3,
    color: Palette.textPrimary,
    textAlign: 'center',
  },
  message: {
    ...Typography.body,
    color: Palette.textSecondary,
    textAlign: 'center',
  },
  button: {
    marginTop: 8,
    minWidth: 140,
  },
});

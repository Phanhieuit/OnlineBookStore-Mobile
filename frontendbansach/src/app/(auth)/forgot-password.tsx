import React, { useState } from 'react';
import {
  KeyboardAvoidingView,
  Platform,
  ScrollView,
  StyleSheet,
  Text,
  View,
} from 'react-native';
import { zodResolver } from '@hookform/resolvers/zod';
import { router } from 'expo-router';
import { Controller, useForm } from 'react-hook-form';
import { SafeAreaView } from 'react-native-safe-area-context';
import { CheckCircle2, KeyRound, Mail } from 'lucide-react-native';

import { AppHeader } from '@/components/common/AppHeader';
import { CustomTextInput } from '@/components/common/CustomTextInput';
import { PrimaryButton } from '@/components/common/PrimaryButton';
import { SecondaryButton } from '@/components/common/SecondaryButton';
import { Palette, Radii, Shadows, Typography } from '@/constants/theme';
import { authService } from '@/services/auth/authService';
import { forgotPasswordSchema, type ForgotPasswordFormValues } from '@/utils/validation';

export default function ForgotPasswordScreen() {
  const [sentMessage, setSentMessage] = useState<string | null>(null);
  const [serverError, setServerError] = useState<string | null>(null);

  const {
    control,
    handleSubmit,
    reset,
    formState: { errors, isSubmitting },
  } = useForm<ForgotPasswordFormValues>({
    resolver: zodResolver(forgotPasswordSchema),
    defaultValues: {
      email: '',
    },
  });

  const onSubmit = async (values: ForgotPasswordFormValues) => {
    try {
      setServerError(null);
      const res = await authService.forgotPassword(values.email);
      setSentMessage(res.message);
    } catch (err) {
      setServerError(
        err instanceof Error ? err.message : 'Không thể gửi yêu cầu. Vui lòng thử lại.'
      );
    }
  };

  return (
    <SafeAreaView style={styles.safe}>
      <AppHeader title="Quên mật khẩu" subtitle="Khôi phục quyền truy cập tài khoản" />

      <KeyboardAvoidingView
        style={styles.flex}
        behavior={Platform.OS === 'ios' ? 'padding' : 'height'}
      >
        <ScrollView
          contentContainerStyle={styles.scrollContent}
          keyboardShouldPersistTaps="handled"
          showsVerticalScrollIndicator={false}
        >
          {sentMessage ? (
            <View style={styles.resultCard}>
              <View style={styles.successIconWrap}>
                <CheckCircle2 size={42} color={Palette.success} strokeWidth={1.8} />
              </View>
              <Text style={styles.resultTitle}>Yêu cầu đã được gửi</Text>
              <Text style={styles.resultDesc}>{sentMessage}</Text>

              <View style={styles.resultActions}>
                <PrimaryButton
                  title="Quay lại Đăng nhập"
                  onPress={() => router.replace('/(auth)/login')}
                  style={{ width: '100%' }}
                />
                <SecondaryButton
                  title="Gửi lại với email khác"
                  variant="soft"
                  onPress={() => {
                    setSentMessage(null);
                    reset();
                  }}
                  style={{ width: '100%' }}
                />
              </View>
            </View>
          ) : (
            <View style={styles.card}>
              <View style={styles.iconCircle}>
                <KeyRound size={28} color={Palette.primary} />
              </View>
              <Text style={styles.heading}>Đặt lại mật khẩu của bạn</Text>
              <Text style={styles.desc}>
                Nhập địa chỉ email đã đăng ký với BookStore. Chúng tôi sẽ gửi hướng dẫn đặt lại mật khẩu ngay lập tức.
              </Text>

              {serverError ? (
                <View style={styles.errorBanner}>
                  <Text style={styles.errorText}>{serverError}</Text>
                </View>
              ) : null}

              <Controller
                control={control}
                name="email"
                render={({ field: { onChange, onBlur, value } }) => (
                  <CustomTextInput
                    label="Email khôi phục"
                    placeholder="minhanh@bookstore.vn"
                    autoCapitalize="none"
                    keyboardType="email-address"
                    value={value}
                    onChangeText={onChange}
                    onBlur={onBlur}
                    error={errors.email?.message}
                    leftIcon={<Mail size={18} color={Palette.textSecondary} />}
                  />
                )}
              />

              <PrimaryButton
                title="Xác nhận gửi yêu cầu"
                onPress={handleSubmit(onSubmit)}
                loading={isSubmitting}
                style={{ marginTop: 6 }}
              />
            </View>
          )}
        </ScrollView>
      </KeyboardAvoidingView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: {
    flex: 1,
    backgroundColor: Palette.background,
  },
  flex: {
    flex: 1,
  },
  scrollContent: {
    paddingHorizontal: 20,
    paddingTop: 18,
    paddingBottom: 32,
  },
  card: {
    backgroundColor: Palette.surface,
    borderRadius: Radii.xl,
    padding: 22,
    gap: 14,
    ...Shadows.card,
  },
  iconCircle: {
    width: 56,
    height: 56,
    borderRadius: Radii.lg,
    backgroundColor: Palette.primaryLight,
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: 4,
  },
  heading: {
    ...Typography.h2,
    color: Palette.textPrimary,
  },
  desc: {
    ...Typography.body,
    color: Palette.textSecondary,
    lineHeight: 21,
  },
  errorBanner: {
    backgroundColor: Palette.errorLight,
    padding: 12,
    borderRadius: Radii.md,
  },
  errorText: {
    ...Typography.captionMedium,
    color: Palette.error,
  },
  resultCard: {
    backgroundColor: Palette.surface,
    borderRadius: Radii.xl,
    padding: 26,
    alignItems: 'center',
    gap: 12,
    ...Shadows.card,
  },
  successIconWrap: {
    width: 78,
    height: 78,
    borderRadius: Radii.pill,
    backgroundColor: Palette.successLight,
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: 4,
  },
  resultTitle: {
    ...Typography.h2,
    color: Palette.textPrimary,
    textAlign: 'center',
  },
  resultDesc: {
    ...Typography.body,
    color: Palette.textSecondary,
    textAlign: 'center',
    lineHeight: 22,
  },
  resultActions: {
    width: '100%',
    gap: 10,
    marginTop: 10,
  },
});

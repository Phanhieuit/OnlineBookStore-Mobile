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
import { Lock } from 'lucide-react-native';

import { AppHeader } from '@/components/common/AppHeader';
import { CustomTextInput } from '@/components/common/CustomTextInput';
import { PrimaryButton } from '@/components/common/PrimaryButton';
import { showToast } from '@/components/common/ToastBanner';
import { Palette, Radii, Shadows, Typography } from '@/constants/theme';
import { authService } from '@/services/auth/authService';
import {
  changePasswordSchema,
  type ChangePasswordFormValues,
} from '@/utils/validation';

export default function ChangePasswordScreen() {
  const [serverError, setServerError] = useState<string | null>(null);

  const {
    control,
    handleSubmit,
    formState: { errors, isSubmitting },
  } = useForm<ChangePasswordFormValues>({
    resolver: zodResolver(changePasswordSchema),
    defaultValues: {
      currentPassword: '',
      newPassword: '',
      confirmNewPassword: '',
    },
  });

  const onSubmit = async (values: ChangePasswordFormValues) => {
    try {
      setServerError(null);
      const res = await authService.changePassword(
        values.currentPassword,
        values.newPassword
      );
      showToast(res.message);
      router.back();
    } catch (err) {
      setServerError(
        err instanceof Error ? err.message : 'Đổi mật khẩu thất bại'
      );
    }
  };

  return (
    <SafeAreaView edges={['top']} style={styles.safe}>
      <AppHeader title="Đổi mật khẩu" />

      <KeyboardAvoidingView
        style={{ flex: 1 }}
        behavior={Platform.OS === 'ios' ? 'padding' : undefined}
      >
        <ScrollView
          contentContainerStyle={styles.scrollContent}
          keyboardShouldPersistTaps="handled"
        >
          <View style={styles.card}>
            {serverError ? (
              <View style={styles.errorBox}>
                <Text style={styles.errorText}>{serverError}</Text>
              </View>
            ) : null}

            <Controller
              control={control}
              name="currentPassword"
              render={({ field: { onChange, onBlur, value } }) => (
                <CustomTextInput
                  label="Mật khẩu hiện tại"
                  placeholder="Nhập mật khẩu hiện tại"
                  isPassword
                  value={value}
                  onChangeText={onChange}
                  onBlur={onBlur}
                  error={errors.currentPassword?.message}
                  leftIcon={<Lock size={18} color={Palette.textSecondary} />}
                />
              )}
            />

            <Controller
              control={control}
              name="newPassword"
              render={({ field: { onChange, onBlur, value } }) => (
                <CustomTextInput
                  label="Mật khẩu mới"
                  placeholder="Ít nhất 8 ký tự, gồm chữ và số"
                  isPassword
                  value={value}
                  onChangeText={onChange}
                  onBlur={onBlur}
                  error={errors.newPassword?.message}
                  leftIcon={<Lock size={18} color={Palette.textSecondary} />}
                />
              )}
            />

            <Controller
              control={control}
              name="confirmNewPassword"
              render={({ field: { onChange, onBlur, value } }) => (
                <CustomTextInput
                  label="Xác nhận mật khẩu mới"
                  placeholder="Nhập lại mật khẩu mới"
                  isPassword
                  value={value}
                  onChangeText={onChange}
                  onBlur={onBlur}
                  error={errors.confirmNewPassword?.message}
                  leftIcon={<Lock size={18} color={Palette.textSecondary} />}
                />
              )}
            />

            <PrimaryButton
              title="Cập nhật mật khẩu"
              onPress={handleSubmit(onSubmit)}
              loading={isSubmitting}
              style={{ marginTop: 6 }}
            />
          </View>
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
  scrollContent: {
    padding: 16,
  },
  card: {
    backgroundColor: Palette.surface,
    borderRadius: Radii.xl,
    padding: 18,
    gap: 16,
    ...Shadows.card,
  },
  errorBox: {
    backgroundColor: Palette.errorLight,
    padding: 12,
    borderRadius: Radii.md,
  },
  errorText: {
    ...Typography.captionMedium,
    color: Palette.error,
  },
});

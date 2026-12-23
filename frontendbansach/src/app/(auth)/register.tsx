import React, { useState } from 'react';
import {
  KeyboardAvoidingView,
  Platform,
  Pressable,
  ScrollView,
  StyleSheet,
  Text,
  View,
} from 'react-native';
import { zodResolver } from '@hookform/resolvers/zod';
import { router } from 'expo-router';
import { Controller, useForm } from 'react-hook-form';
import { SafeAreaView } from 'react-native-safe-area-context';
import { Check, Lock, Mail, Phone, User } from 'lucide-react-native';

import { AppHeader } from '@/components/common/AppHeader';
import { CustomTextInput } from '@/components/common/CustomTextInput';
import { PrimaryButton } from '@/components/common/PrimaryButton';
import { showToast } from '@/components/common/ToastBanner';
import { Palette, Radii, Typography } from '@/constants/theme';
import { authService } from '@/services/auth/authService';
import { registerSchema, type RegisterFormValues } from '@/utils/validation';

export default function RegisterScreen() {
  const [serverError, setServerError] = useState<string | null>(null);

  const {
    control,
    handleSubmit,
    formState: { errors, isSubmitting },
  } = useForm<RegisterFormValues>({
    resolver: zodResolver(registerSchema),
    defaultValues: {
      fullName: '',
      email: '',
      phone: '',
      password: '',
      confirmPassword: '',
      acceptTerms: false,
    },
  });

  const onSubmit = async (values: RegisterFormValues) => {
    try {
      setServerError(null);
      await authService.register({
        fullName: values.fullName,
        email: values.email,
        phone: values.phone,
        password: values.password,
        confirmPassword: values.confirmPassword,
      });
      showToast('Tạo tài khoản thành công! Chào mừng bạn đến BookStore.');
      router.replace('/(tabs)');
    } catch (err) {
      const msg = err instanceof Error ? err.message : 'Đăng ký thất bại.';
      setServerError(msg);
    }
  };

  return (
    <SafeAreaView style={styles.safe}>
      <AppHeader title="Tạo tài khoản" subtitle="Gia nhập cộng đồng yêu sách" />

      <KeyboardAvoidingView
        style={styles.flex}
        behavior={Platform.OS === 'ios' ? 'padding' : 'height'}
      >
        <ScrollView
          contentContainerStyle={styles.scrollContent}
          keyboardShouldPersistTaps="handled"
          showsVerticalScrollIndicator={false}
        >
          {serverError ? (
            <View style={styles.errorBanner}>
              <Text style={styles.errorBannerText}>{serverError}</Text>
            </View>
          ) : null}

          <View style={styles.form}>
            <Controller
              control={control}
              name="fullName"
              render={({ field: { onChange, onBlur, value } }) => (
                <CustomTextInput
                  label="Họ và tên"
                  placeholder="Ví dụ: Nguyễn Minh Anh"
                  value={value}
                  onChangeText={onChange}
                  onBlur={onBlur}
                  error={errors.fullName?.message}
                  leftIcon={<User size={18} color={Palette.textSecondary} />}
                />
              )}
            />

            <Controller
              control={control}
              name="email"
              render={({ field: { onChange, onBlur, value } }) => (
                <CustomTextInput
                  label="Email"
                  placeholder="example@email.com"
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

            <Controller
              control={control}
              name="phone"
              render={({ field: { onChange, onBlur, value } }) => (
                <CustomTextInput
                  label="Số điện thoại"
                  placeholder="0912345678"
                  keyboardType="phone-pad"
                  value={value}
                  onChangeText={onChange}
                  onBlur={onBlur}
                  error={errors.phone?.message}
                  leftIcon={<Phone size={18} color={Palette.textSecondary} />}
                />
              )}
            />

            <Controller
              control={control}
              name="password"
              render={({ field: { onChange, onBlur, value } }) => (
                <CustomTextInput
                  label="Mật khẩu"
                  placeholder="Ít nhất 8 ký tự, gồm chữ và số"
                  isPassword
                  value={value}
                  onChangeText={onChange}
                  onBlur={onBlur}
                  error={errors.password?.message}
                  leftIcon={<Lock size={18} color={Palette.textSecondary} />}
                />
              )}
            />

            <Controller
              control={control}
              name="confirmPassword"
              render={({ field: { onChange, onBlur, value } }) => (
                <CustomTextInput
                  label="Xác nhận mật khẩu"
                  placeholder="Nhập lại mật khẩu"
                  isPassword
                  value={value}
                  onChangeText={onChange}
                  onBlur={onBlur}
                  error={errors.confirmPassword?.message}
                  leftIcon={<Lock size={18} color={Palette.textSecondary} />}
                />
              )}
            />

            <Controller
              control={control}
              name="acceptTerms"
              render={({ field: { value, onChange } }) => (
                <View style={styles.termsWrap}>
                  <Pressable
                    onPress={() => onChange(!value)}
                    style={styles.termsRow}
                  >
                    <View style={[styles.checkbox, value && styles.checkboxChecked]}>
                      {value ? <Check size={13} color={Palette.white} strokeWidth={3} /> : null}
                    </View>
                    <Text style={styles.termsText}>
                      Tôi đồng ý với{' '}
                      <Text style={styles.termsHighlight}>Điều khoản dịch vụ</Text> và{' '}
                      <Text style={styles.termsHighlight}>Chính sách bảo mật</Text> của BookStore.
                    </Text>
                  </Pressable>
                  {errors.acceptTerms?.message ? (
                    <Text style={styles.termsError}>{errors.acceptTerms.message}</Text>
                  ) : null}
                </View>
              )}
            />

            <PrimaryButton
              title="Đăng ký tài khoản"
              onPress={handleSubmit(onSubmit)}
              loading={isSubmitting}
              style={styles.submitBtn}
            />
          </View>

          <View style={styles.footerRow}>
            <Text style={styles.footerText}>Đã có tài khoản?</Text>
            <Pressable onPress={() => router.back()} hitSlop={8}>
              <Text style={styles.loginLink}>Đăng nhập</Text>
            </Pressable>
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
  flex: {
    flex: 1,
  },
  scrollContent: {
    paddingHorizontal: 22,
    paddingTop: 8,
    paddingBottom: 32,
    gap: 18,
  },
  errorBanner: {
    backgroundColor: Palette.errorLight,
    paddingHorizontal: 14,
    paddingVertical: 12,
    borderRadius: Radii.lg,
  },
  errorBannerText: {
    ...Typography.captionMedium,
    color: Palette.error,
  },
  form: {
    gap: 14,
  },
  termsWrap: {
    gap: 6,
    marginTop: 4,
  },
  termsRow: {
    flexDirection: 'row',
    alignItems: 'flex-start',
    gap: 10,
  },
  checkbox: {
    width: 20,
    height: 20,
    marginTop: 2,
    borderRadius: 6,
    borderWidth: 1.5,
    borderColor: Palette.border,
    backgroundColor: Palette.surface,
    alignItems: 'center',
    justifyContent: 'center',
  },
  checkboxChecked: {
    backgroundColor: Palette.primary,
    borderColor: Palette.primary,
  },
  termsText: {
    flex: 1,
    ...Typography.caption,
    fontSize: 13,
    lineHeight: 19,
    color: Palette.textSecondary,
  },
  termsHighlight: {
    color: Palette.primary,
    fontWeight: '600',
  },
  termsError: {
    ...Typography.caption,
    color: Palette.error,
    marginLeft: 30,
  },
  submitBtn: {
    marginTop: 8,
  },
  footerRow: {
    flexDirection: 'row',
    justifyContent: 'center',
    alignItems: 'center',
    gap: 6,
    marginTop: 4,
  },
  footerText: {
    ...Typography.body,
    color: Palette.textSecondary,
  },
  loginLink: {
    ...Typography.bodyMedium,
    color: Palette.primary,
    fontWeight: '700',
  },
});

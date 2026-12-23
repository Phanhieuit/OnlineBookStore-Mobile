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
import { Image } from 'expo-image';
import { router } from 'expo-router';
import { Controller, useForm } from 'react-hook-form';
import { SafeAreaView } from 'react-native-safe-area-context';
import { Check, Lock, Mail } from 'lucide-react-native';

import { CustomTextInput } from '@/components/common/CustomTextInput';
import { PrimaryButton } from '@/components/common/PrimaryButton';
import { showToast } from '@/components/common/ToastBanner';
import { Palette, Radii, Shadows, Typography } from '@/constants/theme';
import { authService } from '@/services/auth/authService';
import { useAuthStore } from '@/store/authStore';
import { loginSchema, type LoginFormValues } from '@/utils/validation';

export default function LoginScreen() {
  const rememberedIdentifier = useAuthStore((s) => s.rememberedIdentifier);
  const [serverError, setServerError] = useState<string | null>(null);

  const {
    control,
    handleSubmit,
    formState: { errors, isSubmitting },
  } = useForm<LoginFormValues>({
    resolver: zodResolver(loginSchema),
    defaultValues: {
      identifier: rememberedIdentifier || 'minhanh@bookstore.vn',
      password: '',
      rememberMe: true,
    },
  });

  const onSubmit = async (values: LoginFormValues) => {
    try {
      setServerError(null);
      await authService.login(values);
      showToast('Chào mừng bạn quay lại BookStore!');
      router.replace('/(tabs)');
    } catch (err) {
      const msg =
        err instanceof Error ? err.message : 'Đăng nhập thất bại. Vui lòng thử lại.';
      setServerError(msg);
    }
  };


  return (
    <SafeAreaView style={styles.safe}>
      <KeyboardAvoidingView
        style={styles.flex}
        behavior={Platform.OS === 'ios' ? 'padding' : 'height'}
      >
        <ScrollView
          contentContainerStyle={styles.scrollContent}
          keyboardShouldPersistTaps="handled"
          showsVerticalScrollIndicator={false}
        >
          <View style={styles.header}>
            <View style={styles.logoWrap}>
              <Image
                source={require('@/assets/images/bookstore-logo.jpg')}
                style={styles.logo}
                contentFit="cover"
              />
            </View>
            <Text style={styles.title}>Đăng nhập</Text>
            <Text style={styles.subtitle}>
              Tiếp tục hành trình khám phá những cuốn sách truyền cảm hứng cùng BookStore.
            </Text>
          </View>


          {serverError ? (
            <View style={styles.errorBanner}>
              <Text style={styles.errorBannerText}>{serverError}</Text>
            </View>
          ) : null}

          <View style={styles.form}>
            <Controller
              control={control}
              name="identifier"
              render={({ field: { onChange, onBlur, value } }) => (
                <CustomTextInput
                  label="Email hoặc số điện thoại"
                  placeholder="Nhập email hoặc số điện thoại"
                  autoCapitalize="none"
                  keyboardType="email-address"
                  value={value}
                  onChangeText={onChange}
                  onBlur={onBlur}
                  error={errors.identifier?.message}
                  leftIcon={<Mail size={18} color={Palette.textSecondary} />}
                />
              )}
            />

            <Controller
              control={control}
              name="password"
              render={({ field: { onChange, onBlur, value } }) => (
                <CustomTextInput
                  label="Mật khẩu"
                  placeholder="Nhập mật khẩu (tối thiểu 6 ký tự)"
                  isPassword
                  value={value}
                  onChangeText={onChange}
                  onBlur={onBlur}
                  error={errors.password?.message}
                  leftIcon={<Lock size={18} color={Palette.textSecondary} />}
                />
              )}
            />

            <View style={styles.optionsRow}>
              <Controller
                control={control}
                name="rememberMe"
                render={({ field: { value, onChange } }) => (
                  <Pressable
                    onPress={() => onChange(!value)}
                    hitSlop={8}
                    style={styles.rememberRow}
                  >
                    <View style={[styles.checkbox, value && styles.checkboxChecked]}>
                      {value ? <Check size={13} color={Palette.white} strokeWidth={3} /> : null}
                    </View>
                    <Text style={styles.rememberText}>Ghi nhớ đăng nhập</Text>
                  </Pressable>
                )}
              />

              <Pressable
                onPress={() => router.push('/(auth)/forgot-password')}
                hitSlop={8}
              >
                <Text style={styles.forgotText}>Quên mật khẩu?</Text>
              </Pressable>
            </View>

            <PrimaryButton
              title="Đăng nhập"
              onPress={handleSubmit(onSubmit)}
              loading={isSubmitting}
              style={styles.submitBtn}
            />
          </View>

          <View style={styles.footerRow}>
            <Text style={styles.footerText}>Chưa có tài khoản BookStore?</Text>
            <Pressable
              onPress={() => router.push('/(auth)/register')}
              hitSlop={8}
            >
              <Text style={styles.registerLink}>Đăng ký ngay</Text>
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
    flexGrow: 1,
    paddingHorizontal: 22,
    paddingTop: 24,
    paddingBottom: 32,
    justifyContent: 'center',
    gap: 20,
  },
  header: {
    alignItems: 'flex-start',
    gap: 8,
  },
  logoWrap: {
    width: 60,
    height: 60,
    borderRadius: 16,
    overflow: 'hidden',
    backgroundColor: Palette.surface,
    marginBottom: 8,
    ...Shadows.card,
  },
  logo: {
    width: '100%',
    height: '100%',
  },
  title: {
    ...Typography.display,
    color: Palette.textPrimary,
  },
  subtitle: {
    ...Typography.body,
    color: Palette.textSecondary,
    lineHeight: 21,
  },
  demoBanner: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    backgroundColor: Palette.primaryLight,
    paddingHorizontal: 14,
    paddingVertical: 11,
    borderRadius: Radii.lg,
  },
  demoText: {
    flex: 1,
    ...Typography.captionMedium,
    color: Palette.primaryDark,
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
    gap: 16,
  },
  optionsRow: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    marginTop: 2,
  },
  rememberRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
  },
  checkbox: {
    width: 20,
    height: 20,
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
  rememberText: {
    ...Typography.body,
    color: Palette.textPrimary,
  },
  forgotText: {
    ...Typography.bodyMedium,
    color: Palette.primary,
  },
  submitBtn: {
    marginTop: 6,
  },
  footerRow: {
    flexDirection: 'row',
    justifyContent: 'center',
    alignItems: 'center',
    gap: 6,
    marginTop: 8,
  },
  footerText: {
    ...Typography.body,
    color: Palette.textSecondary,
  },
  registerLink: {
    ...Typography.bodyMedium,
    color: Palette.primary,
    fontWeight: '700',
  },
});

import React, { useState } from 'react';
import {
  KeyboardAvoidingView,
  Platform,
  ScrollView,
  StyleSheet,
  View,
  Text, Pressable,
} from 'react-native';
import { zodResolver } from '@hookform/resolvers/zod';
import { router } from 'expo-router';
import { Controller, useForm } from 'react-hook-form';
import { SafeAreaView } from 'react-native-safe-area-context';
import { Mail, Phone, User } from 'lucide-react-native';

import { AppHeader } from '@/components/common/AppHeader';
import { CustomTextInput } from '@/components/common/CustomTextInput';
import { PrimaryButton } from '@/components/common/PrimaryButton';
import { showToast } from '@/components/common/ToastBanner';
import { Palette, Radii, Shadows } from '@/constants/theme';
import { GUEST_USER, useAuthStore } from '@/store/authStore';
import { profileEditSchema, type ProfileEditFormValues } from '@/utils/validation';
import * as ImagePicker from 'expo-image-picker';
import { Image } from 'expo-image';
import { apiClient } from '@/services/api/client';

export default function EditProfileScreen() {
  const user = useAuthStore((s) => s.user) ?? GUEST_USER;
  const updateUserProfile = useAuthStore((s) => s.updateUserProfile);
  const [uploading, setUploading] = useState(false);
  const chooseAvatar = async () => {
    try {
      const result = await ImagePicker.launchImageLibraryAsync({ mediaTypes: ['images'], allowsEditing: true, aspect: [1,1], quality: 0.8 });
      if (result.canceled) return;
      const asset = result.assets[0];
      const form = new FormData();
      if (Platform.OS === 'web') form.append('avatar', await (await fetch(asset.uri)).blob(), asset.fileName ?? 'avatar.jpg');
      else form.append('avatar', { uri: asset.uri, name: asset.fileName ?? 'avatar.jpg', type: asset.mimeType ?? 'image/jpeg' } as unknown as Blob);
      setUploading(true);
      await apiClient.post('/user/avatar', form, { headers: { 'Content-Type': 'multipart/form-data' } });
      await useAuthStore.getState().refreshProfile();
      showToast('Đã cập nhật ảnh đại diện');
    } catch (error) { showToast(error instanceof Error ? error.message : 'Không tải được ảnh', 'error'); }
    finally { setUploading(false); }
  };

  const {
    control,
    handleSubmit,
    formState: { errors, isSubmitting },
  } = useForm<ProfileEditFormValues>({
    resolver: zodResolver(profileEditSchema),
    defaultValues: {
      fullName: user.fullName,
      email: user.email,
      phone: user.phone,
    },
  });

  const onSubmit = async (values: ProfileEditFormValues) => {
    try {
      await updateUserProfile(values);
      showToast('Đã cập nhật thông tin cá nhân');
      router.back();
    } catch (error) {
      showToast(error instanceof Error ? error.message : 'Không thể lưu hồ sơ', 'error');
    }
  };

  return (
    <SafeAreaView edges={['top']} style={styles.safe}>
      <AppHeader title="Thông tin cá nhân" />

      <KeyboardAvoidingView
        style={{ flex: 1 }}
        behavior={Platform.OS === 'ios' ? 'padding' : undefined}
      >
        <ScrollView
          contentContainerStyle={styles.scrollContent}
          keyboardShouldPersistTaps="handled"
        >
          <View style={styles.card}>
            <Pressable onPress={chooseAvatar} disabled={uploading} style={{ alignItems: 'center', gap: 8 }}>
              {user.avatarUrl ? <Image source={user.avatarUrl} style={{ width: 88, height: 88, borderRadius: 44 }} /> : null}
              <Text>{uploading ? 'Đang tải ảnh...' : 'Chọn ảnh đại diện'}</Text>
            </Pressable>
            <Controller
              control={control}
              name="fullName"
              render={({ field: { onChange, onBlur, value } }) => (
                <CustomTextInput
                  label="Họ và tên"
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
                  keyboardType="phone-pad"
                  value={value}
                  onChangeText={onChange}
                  onBlur={onBlur}
                  error={errors.phone?.message}
                  leftIcon={<Phone size={18} color={Palette.textSecondary} />}
                />
              )}
            />

            <PrimaryButton
              title="Lưu thay đổi"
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
});

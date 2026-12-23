import React, { useState } from 'react';
import {
  FlatList,
  KeyboardAvoidingView,
  Modal,
  Platform,
  Pressable,
  ScrollView,
  StyleSheet,
  Text,
  View,
} from 'react-native';
import { zodResolver } from '@hookform/resolvers/zod';
import { Controller, useForm } from 'react-hook-form';
import { SafeAreaView } from 'react-native-safe-area-context';
import { Check, MapPin, Plus, Trash2, X } from 'lucide-react-native';

import { AppHeader } from '@/components/common/AppHeader';
import { CustomTextInput } from '@/components/common/CustomTextInput';
import { EmptyState } from '@/components/common/EmptyState';
import { PrimaryButton } from '@/components/common/PrimaryButton';
import { showToast } from '@/components/common/ToastBanner';
import { Palette, Radii, Shadows, Typography } from '@/constants/theme';
import { useAddressMutation, useProfileQuery } from '@/hooks/useProfile';
import { useAuthStore } from '@/store/authStore';
import { LoadingState } from '@/components/common/LoadingState';
import { ErrorState } from '@/components/common/ErrorState';
import { addressSchema, type AddressFormValues } from '@/utils/validation';

export default function AddressesScreen() {
  const { isLoading, isError, refetch } = useProfileQuery();
  const addresses = useAuthStore((s) => s.user?.addresses) ?? [];
  const mutation = useAddressMutation();
  const runAddressAction = async (action: Parameters<typeof mutation.mutateAsync>[0], message: string) => {
    try { await mutation.mutateAsync(action); showToast(message); return true; }
    catch (error) { showToast(error instanceof Error ? error.message : 'Không thể cập nhật địa chỉ', 'error'); return false; }
  };

  const [modalVisible, setModalVisible] = useState(false);
  const [editingId, setEditingId] = useState<string | null>(null);

  const {
    control,
    handleSubmit,
    reset,
    formState: { errors },
  } = useForm<AddressFormValues>({
    resolver: zodResolver(addressSchema),
    defaultValues: {
      recipientName: '',
      phone: '',
      street: '',
      ward: '',
      district: '',
      city: '',
      label: 'Khác',
    },
  });

  const onSubmit = async (values: AddressFormValues) => {
    const address = { ...values, isDefault: addresses.length === 0 };
    const saved = await runAddressAction(editingId ? { type: 'edit', id: editingId, address } : { type: 'add', address }, editingId ? 'Đã cập nhật địa chỉ' : 'Đã thêm địa chỉ giao hàng mới');
    if (saved) { setModalVisible(false); reset(); }
  };

  return (
    <SafeAreaView edges={['top']} style={styles.safe}>
      <AppHeader
        title="Sổ địa chỉ"
        subtitle={`${addresses.length} địa chỉ đã lưu`}
        rightElement={
          <Pressable
            onPress={() => { reset(); setEditingId(null); setModalVisible(true); }}
            style={styles.addHeaderBtn}
          >
            <Plus size={18} color={Palette.white} />
          </Pressable>
        }
      />

      <FlatList
        ListHeaderComponent={isLoading ? <LoadingState /> : isError ? <ErrorState onRetry={refetch} /> : undefined}
        data={addresses}
        keyExtractor={(item) => item.id}
        contentContainerStyle={styles.listContent}
        ListEmptyComponent={
          <EmptyState
            title="Chưa có địa chỉ nào"
            description="Thêm địa chỉ giao hàng để thanh toán nhanh chóng hơn."
            icon={<MapPin size={32} color={Palette.primary} />}
            actionLabel="Thêm địa chỉ mới"
            onAction={() => { reset(); setEditingId(null); setModalVisible(true); }}
          />
        }
        renderItem={({ item }) => (
          <View style={[styles.card, item.isDefault && styles.cardDefault]}>
            <View style={styles.cardTop}>
              <View style={styles.labelRow}>
                <View style={styles.labelPill}>
                  <Text style={styles.labelPillText}>Địa chỉ giao hàng</Text>
                </View>
                {item.isDefault ? (
                  <View style={styles.defaultPill}>
                    <Check size={12} color={Palette.success} />
                    <Text style={styles.defaultPillText}>Mặc định</Text>
                  </View>
                ) : null}
              </View>

              <Pressable
                disabled={mutation.isPending}
                onPress={() => runAddressAction({ type: 'delete', id: item.id }, 'Đã xóa địa chỉ')}
                hitSlop={8}
              >
                <Trash2 size={17} color={Palette.textSecondary} />
              </Pressable>
            </View>

            <Text style={styles.recipient}>
              {item.recipientName} • {item.phone}
            </Text>
            <Text style={styles.addressText}>
              {item.street}, {item.ward}, {item.district}, {item.city}
            </Text>
            <Pressable disabled={mutation.isPending} onPress={() => { reset(item); setEditingId(item.id); setModalVisible(true); }}>
              <Text style={styles.setDefaultText}>Sửa địa chỉ</Text>
            </Pressable>

            {!item.isDefault ? (
              <Pressable
                disabled={mutation.isPending}
                onPress={() => runAddressAction({ type: 'default', id: item.id }, 'Đã đặt làm địa chỉ mặc định')}
                style={styles.setDefaultBtn}
              >
                <Text style={styles.setDefaultText}>Đặt làm mặc định</Text>
              </Pressable>
            ) : null}
          </View>
        )}
      />

      <Modal
        visible={modalVisible}
        animationType="slide"
        transparent
        onRequestClose={() => setModalVisible(false)}
      >
        <KeyboardAvoidingView
          behavior={Platform.OS === 'ios' ? 'padding' : undefined}
          style={styles.modalOverlay}
        >
          <View style={styles.modalSheet}>
            <View style={styles.modalHeader}>
              <Text style={styles.modalTitle}>{editingId ? 'Sửa địa chỉ' : 'Thêm địa chỉ mới'}</Text>
              <Pressable
                onPress={() => setModalVisible(false)}
                style={styles.closeBtn}
              >
                <X size={20} color={Palette.textPrimary} />
              </Pressable>
            </View>

            <ScrollView
              contentContainerStyle={styles.modalBody}
              keyboardShouldPersistTaps="handled"
            >
              <Controller
                control={control}
                name="recipientName"
                render={({ field: { onChange, onBlur, value } }) => (
                  <CustomTextInput
                    label="Tên người nhận"
                    placeholder="Nguyễn Văn A"
                    value={value}
                    onChangeText={onChange}
                    onBlur={onBlur}
                    error={errors.recipientName?.message}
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
                  />
                )}
              />

              <Controller
                control={control}
                name="street"
                render={({ field: { onChange, onBlur, value } }) => (
                  <CustomTextInput
                    label="Số nhà, tên đường"
                    placeholder="142 Nguyễn Thị Minh Khai"
                    value={value}
                    onChangeText={onChange}
                    onBlur={onBlur}
                    error={errors.street?.message}
                  />
                )}
              />

              <Controller
                control={control}
                name="ward"
                render={({ field: { onChange, onBlur, value } }) => (
                  <CustomTextInput
                    label="Phường / Xã"
                    placeholder="Phường Võ Thị Sáu"
                    value={value}
                    onChangeText={onChange}
                    onBlur={onBlur}
                    error={errors.ward?.message}
                  />
                )}
              />

              <Controller
                control={control}
                name="district"
                render={({ field: { onChange, onBlur, value } }) => (
                  <CustomTextInput
                    label="Quận / Huyện"
                    placeholder="Quận 3"
                    value={value}
                    onChangeText={onChange}
                    onBlur={onBlur}
                    error={errors.district?.message}
                  />
                )}
              />

              <Controller
                control={control}
                name="city"
                render={({ field: { onChange, onBlur, value } }) => (
                  <CustomTextInput
                    label="Tỉnh / Thành phố"
                    placeholder="TP. Hồ Chí Minh"
                    value={value}
                    onChangeText={onChange}
                    onBlur={onBlur}
                    error={errors.city?.message}
                  />
                )}
              />

              <PrimaryButton
                title="Lưu địa chỉ"
                onPress={handleSubmit(onSubmit)}
                loading={mutation.isPending}
                style={{ marginTop: 6 }}
              />
            </ScrollView>
          </View>
        </KeyboardAvoidingView>
      </Modal>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: {
    flex: 1,
    backgroundColor: Palette.background,
  },
  addHeaderBtn: {
    width: 40,
    height: 40,
    borderRadius: Radii.md,
    backgroundColor: Palette.primary,
    alignItems: 'center',
    justifyContent: 'center',
  },
  listContent: {
    padding: 16,
    gap: 12,
  },
  card: {
    backgroundColor: Palette.surface,
    borderRadius: Radii.xl,
    padding: 16,
    gap: 8,
    borderWidth: 1.2,
    borderColor: 'transparent',
    ...Shadows.card,
  },
  cardDefault: {
    borderColor: Palette.primary,
  },
  cardTop: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
  },
  labelRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
  },
  labelPill: {
    backgroundColor: Palette.primaryLight,
    paddingHorizontal: 10,
    paddingVertical: 4,
    borderRadius: Radii.pill,
  },
  labelPillText: {
    ...Typography.small,
    color: Palette.primaryDark,
    fontWeight: '700',
  },
  defaultPill: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    backgroundColor: Palette.successLight,
    paddingHorizontal: 9,
    paddingVertical: 4,
    borderRadius: Radii.pill,
  },
  defaultPillText: {
    ...Typography.small,
    color: Palette.success,
    fontWeight: '700',
  },
  recipient: {
    ...Typography.title,
    color: Palette.textPrimary,
  },
  addressText: {
    ...Typography.body,
    color: Palette.textSecondary,
    lineHeight: 20,
  },
  setDefaultBtn: {
    alignSelf: 'flex-start',
    paddingVertical: 4,
  },
  setDefaultText: {
    ...Typography.captionMedium,
    color: Palette.primary,
  },
  modalOverlay: {
    flex: 1,
    backgroundColor: 'rgba(26,26,26,0.42)',
    justifyContent: 'flex-end',
  },
  modalSheet: {
    backgroundColor: Palette.background,
    borderTopLeftRadius: 24,
    borderTopRightRadius: 24,
    maxHeight: '88%',
    paddingTop: 18,
  },
  modalHeader: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingHorizontal: 20,
    paddingBottom: 14,
    borderBottomWidth: 1,
    borderBottomColor: Palette.border,
  },
  modalTitle: {
    ...Typography.h2,
    color: Palette.textPrimary,
  },
  closeBtn: {
    width: 36,
    height: 36,
    borderRadius: Radii.pill,
    backgroundColor: Palette.surface,
    alignItems: 'center',
    justifyContent: 'center',
  },
  modalBody: {
    padding: 20,
    gap: 14,
  },
  labelChips: {
    flexDirection: 'row',
    gap: 8,
  },
  lblChip: {
    paddingHorizontal: 14,
    paddingVertical: 8,
    borderRadius: Radii.pill,
    backgroundColor: Palette.surface,
  },
  lblChipActive: {
    backgroundColor: Palette.primary,
  },
  lblChipText: {
    ...Typography.captionMedium,
    color: Palette.textPrimary,
  },
  lblChipTextActive: {
    color: Palette.white,
  },
});

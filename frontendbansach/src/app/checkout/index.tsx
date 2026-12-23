import React, { useEffect, useMemo, useState } from 'react';
import { useQuery } from '@tanstack/react-query';
import {
  KeyboardAvoidingView,
  Platform,
  Pressable,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  View,
} from 'react-native';
import { zodResolver } from '@hookform/resolvers/zod';
import { BookImage } from '@/components/books/BookImage';
import { router } from 'expo-router';
import { Controller, useForm } from 'react-hook-form';
import { SafeAreaView, useSafeAreaInsets } from 'react-native-safe-area-context';
import {
  Banknote,
  Building2,
  CheckCircle2,
  MapPin,
  Phone,
  Smartphone,
  StickyNote,
  Tag,
  User,
} from 'lucide-react-native';

import { AppHeader } from '@/components/common/AppHeader';
import { CustomTextInput } from '@/components/common/CustomTextInput';
import { EmptyState } from '@/components/common/EmptyState';
import { PrimaryButton } from '@/components/common/PrimaryButton';
import { showToast } from '@/components/common/ToastBanner';
import { Palette, Radii, Shadows, Typography } from '@/constants/theme';
import { useCreateOrderMutation } from '@/hooks/useOrders';
import { useCartCatalog } from '@/hooks/useCartCatalog';
import { useProfileQuery } from '@/hooks/useProfile';
import { promotionService } from '@/services/promotions/promotionService';
import { paymentService } from '@/services/payments/paymentService';
import { GUEST_USER, useAuthStore } from '@/store/authStore';
import {
  computeCartSummary,
  useCartStore,
} from '@/store/cartStore';
import type { PaymentMethod } from '@/types';
import { formatCurrency } from '@/utils/format';
import { checkoutSchema, type CheckoutFormValues } from '@/utils/validation';

const PAYMENT_METHODS: {
  id: PaymentMethod;
  title: string;
  subtitle: string;
  Icon: typeof Banknote;
}[] = [
  {
    id: 'COD',
    title: 'Thanh toán khi nhận hàng (COD)',
    subtitle: 'Kiểm tra sách trước khi thanh toán tiền mặt',
    Icon: Banknote,
  },
  {
    id: 'BANK_TRANSFER',
    title: 'Chuyển khoản ngân hàng',
    subtitle: 'Đơn hàng chờ cửa hàng xác nhận thanh toán',
    Icon: Building2,
  },
  {
    id: 'MOMO',
    title: 'Ví điện tử MoMo',
    subtitle: 'Đơn hàng chờ cửa hàng xác nhận thanh toán',
    Icon: Smartphone,
  },
  { id: 'VNPAY', title: 'VNPay', subtitle: 'Thanh toán qua cổng VNPay', Icon: Building2 },
];

export default function CheckoutScreen() {
  const insets = useSafeAreaInsets();
  const user = useAuthStore((s) => s.user) ?? GUEST_USER;
  const { data: profile } = useProfileQuery();
  const addresses = profile?.addresses ?? user.addresses ?? [];
  const catalogQuery = useCartCatalog();
  const { data: promotions = [] } = useQuery({ queryKey: ['promotions'], queryFn: promotionService.getPromotions });
  const { data: availableMethods = [] } = useQuery({ queryKey: ['payment-methods'], queryFn: paymentService.methods });
  const defaultAddress = addresses.find((a) => a.isDefault) ?? addresses[0];

  const items = useCartStore((s) => s.items);
  const appliedVoucherCode = useCartStore((s) => s.appliedVoucherCode);
  const appliedVoucher = useCartStore((s) => s.appliedVoucher);
  const applyVoucher = useCartStore((s) => s.applyVoucher);
  const clearVoucher = useCartStore((s) => s.clearVoucher);
  const removeSelectedItems = useCartStore((s) => s.removeSelectedItems);

  const summary = useMemo(
    () => computeCartSummary(items, appliedVoucherCode, appliedVoucher),
    [items, appliedVoucherCode, appliedVoucher]
  );

  const [paymentMethod, setPaymentMethod] = useState<PaymentMethod>('COD');
  const [voucherInput, setVoucherInput] = useState(appliedVoucherCode ?? '');
  const [checkingVoucher, setCheckingVoucher] = useState(false);

  const createOrderMutation = useCreateOrderMutation();

  const initialAddressString = defaultAddress
    ? `${defaultAddress.street}, ${defaultAddress.ward}, ${defaultAddress.district}, ${defaultAddress.city}`
    : '';

  const {
    control,
    handleSubmit,
    setValue,
    formState: { errors, dirtyFields, isSubmitting },
  } = useForm<CheckoutFormValues>({
    resolver: zodResolver(checkoutSchema),
    defaultValues: {
      fullName: defaultAddress?.recipientName ?? user.fullName,
      phone: defaultAddress?.phone ?? user.phone,
      address: initialAddressString,
      note: '',
    },
  });

  useEffect(() => {
    if (!defaultAddress) return;
    if (!dirtyFields.fullName) setValue('fullName', defaultAddress.recipientName);
    if (!dirtyFields.phone) setValue('phone', defaultAddress.phone);
    if (!dirtyFields.address) setValue('address', [defaultAddress.street, defaultAddress.ward, defaultAddress.district, defaultAddress.city].join(', '));
  }, [defaultAddress, dirtyFields.fullName, dirtyFields.phone, dirtyFields.address, setValue]);

  const handleSelectSavedAddress = (addrId: string) => {
    const found = addresses.find((a) => a.id === addrId);
    if (!found) return;
    setValue('fullName', found.recipientName, { shouldValidate: true, shouldDirty: true });
    setValue('phone', found.phone, { shouldValidate: true, shouldDirty: true });
    setValue(
      'address',
      `${found.street}, ${found.ward}, ${found.district}, ${found.city}`,
      { shouldValidate: true, shouldDirty: true }
    );
  };

  const handleApplyVoucher = async (code?: string) => {
    if (checkingVoucher) return;
    setCheckingVoucher(true);
    const target = code ?? voucherInput;
    const res = await applyVoucher(target);
    setCheckingVoucher(false);
    if (res.ok) {
      setVoucherInput(target.trim().toUpperCase());
      showToast(res.message);
    } else {
      showToast(res.message, 'error');
    }
  };

  const onSubmit = async (values: CheckoutFormValues) => {
    if (checkingVoucher) return;
    if (!useAuthStore.getState().isAuthenticated) { router.push('/(auth)/login'); return; }
    if (catalogQuery.isError || catalogQuery.isPending || catalogQuery.isFetching) { showToast('Vui lòng chờ cập nhật giỏ hàng hoặc thử lại.', 'error'); return; }
    if (summary.selectedItems.some((item) => item.book.stock < item.quantity)) {
      showToast('Có sách không đủ tồn kho. Vui lòng cập nhật giỏ hàng.', 'error'); return;
    }
    if (summary.selectedItems.length === 0) {
      showToast('Không có sản phẩm nào được chọn để đặt hàng', 'error');
      return;
    }

    try {
      if (appliedVoucherCode) {
        const validation = await applyVoucher(appliedVoucherCode);
        if (!validation.ok) { showToast(validation.message, 'error'); return; }
      }
      const order = await createOrderMutation.mutateAsync({
        items: summary.selectedItems,
        subtotal: summary.subtotal,
        discountAmount: summary.voucherDiscount,
        shippingFee: summary.shippingFee,
        totalAmount: summary.total,
        voucherCode: appliedVoucherCode,
        paymentMethod,
        shippingInfo: {
          fullName: values.fullName,
          phone: values.phone,
          address: values.address,
          note: values.note,
        },
      });

      removeSelectedItems();
      router.replace({
        pathname: '/checkout/success',
        params: { orderId: order.id, orderCode: order.orderCode },
      });
    } catch (err) {
      showToast(
        err instanceof Error ? err.message : 'Đặt hàng thất bại. Vui lòng thử lại.',
        'error'
      );
    }
  };

  if (summary.selectedItems.length === 0) {
    return (
      <SafeAreaView style={styles.safe}>
        <AppHeader title="Thanh toán" />
        <EmptyState
          title="Chưa có sản phẩm thanh toán"
          description="Hãy chọn ít nhất một cuốn sách trong giỏ hàng trước khi tiến hành thanh toán."
          actionLabel="Quay lại giỏ hàng"
          onAction={() => router.replace('/(tabs)/cart')}
        />
      </SafeAreaView>
    );
  }

  return (
    <SafeAreaView edges={['top']} style={styles.safe}>
      <AppHeader
        title="Thanh toán"
        subtitle={`${summary.selectedCount} sản phẩm được chọn`}
      />

      <KeyboardAvoidingView
        style={{ flex: 1 }}
        behavior={Platform.OS === 'ios' ? 'padding' : undefined}
      >
        <ScrollView
          showsVerticalScrollIndicator={false}
          keyboardShouldPersistTaps="handled"
          contentContainerStyle={styles.scrollContent}
        >
          {/* Saved Address Quick Pick */}
          {addresses.length > 0 ? (
            <View style={styles.sectionCard}>
              <Text style={styles.sectionTitle}>Chọn nhanh địa chỉ đã lưu</Text>
              <ScrollView
                horizontal
                showsHorizontalScrollIndicator={false}
                contentContainerStyle={styles.savedAddrRow}
              >
                {addresses.map((addr) => (
                  <Pressable
                    key={addr.id}
                    onPress={() => handleSelectSavedAddress(addr.id)}
                    style={styles.savedAddrChip}
                  >
                    <MapPin size={14} color={Palette.primary} />
                    <View>
                      <Text style={styles.savedAddrLabel}>{addr.label}</Text>
                      <Text numberOfLines={1} style={styles.savedAddrSub}>
                        {addr.district}, {addr.city}
                      </Text>
                    </View>
                  </Pressable>
                ))}
              </ScrollView>
            </View>
          ) : null}

          {/* Shipping Form */}
          <View style={styles.sectionCard}>
            <Text style={styles.sectionTitle}>Thông tin nhận hàng</Text>

            <Controller
              control={control}
              name="fullName"
              render={({ field: { onChange, onBlur, value } }) => (
                <CustomTextInput
                  label="Họ và tên người nhận"
                  placeholder="Nhập họ tên"
                  value={value}
                  onChangeText={onChange}
                  onBlur={onBlur}
                  error={errors.fullName?.message}
                  leftIcon={<User size={17} color={Palette.textSecondary} />}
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
                  leftIcon={<Phone size={17} color={Palette.textSecondary} />}
                />
              )}
            />

            <Controller
              control={control}
              name="address"
              render={({ field: { onChange, onBlur, value } }) => (
                <CustomTextInput
                  label="Địa chỉ giao hàng"
                  placeholder="Số nhà, đường, phường/xã, quận/huyện, tỉnh/TP"
                  multiline
                  value={value}
                  onChangeText={onChange}
                  onBlur={onBlur}
                  error={errors.address?.message}
                  leftIcon={<MapPin size={17} color={Palette.textSecondary} />}
                />
              )}
            />

            <Controller
              control={control}
              name="note"
              render={({ field: { onChange, onBlur, value } }) => (
                <CustomTextInput
                  label="Ghi chú đơn hàng (tuỳ chọn)"
                  placeholder="Ví dụ: Giao giờ hành chính, gọi trước khi giao..."
                  value={value ?? ''}
                  onChangeText={onChange}
                  onBlur={onBlur}
                  leftIcon={<StickyNote size={17} color={Palette.textSecondary} />}
                />
              )}
            />
          </View>

          {/* Payment Method */}
          <View style={styles.sectionCard}>
            <Text style={styles.sectionTitle}>Phương thức thanh toán</Text>

            <View style={styles.paymentList}>
              {PAYMENT_METHODS.filter((pm) => pm.id === 'COD' || availableMethods.some((entry) => entry.available && entry.id === pm.id.toLowerCase())).map((pm) => {
                const selected = paymentMethod === pm.id;
                const IconComp = pm.Icon;
                return (
                  <Pressable
                    key={pm.id}
                    onPress={() => setPaymentMethod(pm.id)}
                    style={[
                      styles.paymentOption,
                      selected && styles.paymentOptionActive,
                    ]}
                  >
                    <View
                      style={[
                        styles.paymentIconWrap,
                        selected && styles.paymentIconWrapActive,
                      ]}
                    >
                      <IconComp
                        size={20}
                        color={selected ? Palette.white : Palette.primary}
                      />
                    </View>
                    <View style={{ flex: 1, gap: 2 }}>
                      <Text style={styles.paymentTitle}>{pm.title}</Text>
                      <Text style={styles.paymentSub}>{pm.subtitle}</Text>
                    </View>
                    <CheckCircle2
                      size={20}
                      color={selected ? Palette.primary : Palette.border}
                      fill={selected ? Palette.primaryLight : 'transparent'}
                    />
                  </Pressable>
                );
              })}
            </View>
          </View>

          {/* Voucher */}
          <View style={styles.sectionCard}>
            <View style={styles.voucherHeader}>
              <Tag size={17} color={Palette.primary} />
              <Text style={styles.sectionTitle}>Mã giảm giá</Text>
            </View>

            <View style={styles.voucherInputRow}>
              <TextInput
                value={voucherInput}
                onChangeText={setVoucherInput}
                placeholder="Nhập mã (VD: BOOK10)"
                placeholderTextColor={Palette.textMuted}
                autoCapitalize="characters"
                style={styles.voucherInput}
              />
              {appliedVoucherCode ? (
                <Pressable
                  onPress={() => {
                    clearVoucher();
                    setVoucherInput('');
                  }}
                  style={styles.voucherClearBtn}
                >
                  <Text style={styles.voucherClearText}>Gỡ mã</Text>
                </Pressable>
              ) : (
                <Pressable
                  onPress={() => handleApplyVoucher()}
                  disabled={checkingVoucher || isSubmitting}
                  style={styles.voucherApplyBtn}
                >
                  <Text style={styles.voucherApplyText}>{checkingVoucher ? 'Đang kiểm tra...' : 'Áp dụng'}</Text>
                </Pressable>
              )}
            </View>

            <ScrollView
              horizontal
              showsHorizontalScrollIndicator={false}
              contentContainerStyle={styles.voucherPills}
            >
              {promotions.map((v) => (
                <Pressable
                  key={v.code}
                  disabled={checkingVoucher || isSubmitting}
                  onPress={() => handleApplyVoucher(v.code)}
                  style={[
                    styles.voucherChip,
                    appliedVoucherCode === v.code && styles.voucherChipActive,
                  ]}
                >
                  <Text style={styles.voucherChipCode}>{v.code}</Text>
                  <Text style={styles.voucherChipDesc}>{v.name}</Text>
                </Pressable>
              ))}
            </ScrollView>
          </View>

          {/* Order Items & Cost Summary */}
          <View style={styles.sectionCard}>
            <Text style={styles.sectionTitle}>Thông tin đơn hàng</Text>

            <View style={styles.orderItemsList}>
              {summary.selectedItems.map((item) => (
                <View key={item.book.id} style={styles.orderItemRow}>
                  <BookImage
                    source={item.book.coverImage}
                    title={item.book.title}
                    style={styles.orderItemCover}
                    contentFit="cover"
                  />
                  <View style={{ flex: 1, gap: 3 }}>
                    <Text numberOfLines={2} style={styles.orderItemTitle}>
                      {item.book.title}
                    </Text>
                    <Text style={styles.orderItemMeta}>
                      Số lượng: {item.quantity} × {formatCurrency(item.book.price)}
                    </Text>
                  </View>
                  <Text style={styles.orderItemTotal}>
                    {formatCurrency(item.book.price * item.quantity)}
                  </Text>
                </View>
              ))}
            </View>

            <View style={styles.divider} />

            <View style={styles.costRows}>
              <CostRow
                label="Tạm tính"
                value={formatCurrency(summary.subtotal)}
              />
              <CostRow
                label="Phí vận chuyển"
                value={
                  summary.shippingFee === 0
                    ? 'Miễn phí'
                    : formatCurrency(summary.shippingFee)
                }
                valueColor={summary.shippingFee === 0 ? Palette.success : undefined}
              />
              {summary.voucherDiscount > 0 ? (
                <CostRow
                  label={`Mã giảm giá (${appliedVoucherCode})`}
                  value={`-${formatCurrency(summary.voucherDiscount)}`}
                  valueColor={Palette.success}
                />
              ) : null}
              <View style={styles.divider} />
              <View style={styles.finalTotalRow}>
                <Text style={styles.finalTotalLabel}>Tổng thanh toán</Text>
                <Text style={styles.finalTotalValue}>
                  {formatCurrency(summary.total)}
                </Text>
              </View>
            </View>
          </View>
        </ScrollView>

        <View
          style={[
            styles.bottomBar,
            { paddingBottom: Math.max(insets.bottom, 12) },
          ]}
        >
          <View style={{ flex: 1 }}>
            <Text style={styles.bottomTotalLabel}>Tổng cộng</Text>
            <Text style={styles.bottomTotalValue}>
              {formatCurrency(summary.total)}
            </Text>
          </View>
          <PrimaryButton
            title="Xác nhận đặt hàng"
            onPress={handleSubmit(onSubmit)}
            loading={isSubmitting || createOrderMutation.isPending}
            disabled={checkingVoucher || catalogQuery.isFetching || catalogQuery.isError}
            style={{ flex: 1.5 }}
          />
        </View>
      </KeyboardAvoidingView>
    </SafeAreaView>
  );
}

function CostRow({
  label,
  value,
  valueColor,
}: {
  label: string;
  value: string;
  valueColor?: string;
}) {
  return (
    <View style={styles.costRow}>
      <Text style={styles.costLabel}>{label}</Text>
      <Text
        style={[
          styles.costValue,
          valueColor ? { color: valueColor } : undefined,
        ]}
      >
        {value}
      </Text>
    </View>
  );
}

const styles = StyleSheet.create({
  safe: {
    flex: 1,
    backgroundColor: Palette.background,
  },
  scrollContent: {
    paddingHorizontal: 16,
    paddingBottom: 24,
    gap: 14,
  },
  sectionCard: {
    backgroundColor: Palette.surface,
    borderRadius: Radii.xl,
    padding: 16,
    gap: 12,
    ...Shadows.card,
  },
  sectionTitle: {
    ...Typography.h3,
    fontSize: 16,
    color: Palette.textPrimary,
  },
  savedAddrRow: {
    gap: 10,
  },
  savedAddrChip: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    backgroundColor: Palette.background,
    borderRadius: Radii.lg,
    paddingHorizontal: 12,
    paddingVertical: 10,
    maxWidth: 210,
  },
  savedAddrLabel: {
    ...Typography.captionMedium,
    color: Palette.textPrimary,
  },
  savedAddrSub: {
    ...Typography.small,
    color: Palette.textSecondary,
  },
  paymentList: {
    gap: 10,
  },
  paymentOption: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
    padding: 12,
    borderRadius: Radii.lg,
    backgroundColor: Palette.background,
    borderWidth: 1.2,
    borderColor: 'transparent',
  },
  paymentOptionActive: {
    borderColor: Palette.primary,
    backgroundColor: '#FFF9F6',
  },
  paymentIconWrap: {
    width: 40,
    height: 40,
    borderRadius: Radii.md,
    backgroundColor: Palette.primaryLight,
    alignItems: 'center',
    justifyContent: 'center',
  },
  paymentIconWrapActive: {
    backgroundColor: Palette.primary,
  },
  paymentTitle: {
    ...Typography.title,
    fontSize: 14,
    color: Palette.textPrimary,
  },
  paymentSub: {
    ...Typography.caption,
    color: Palette.textSecondary,
  },
  voucherHeader: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
  },
  voucherInputRow: {
    flexDirection: 'row',
    gap: 8,
  },
  voucherInput: {
    flex: 1,
    height: 46,
    backgroundColor: Palette.background,
    borderRadius: Radii.md,
    paddingHorizontal: 14,
    ...Typography.bodyMedium,
    color: Palette.textPrimary,
  },
  voucherApplyBtn: {
    height: 46,
    paddingHorizontal: 18,
    borderRadius: Radii.md,
    backgroundColor: Palette.primary,
    alignItems: 'center',
    justifyContent: 'center',
  },
  voucherApplyText: {
    ...Typography.captionMedium,
    color: Palette.white,
    fontSize: 13,
  },
  voucherClearBtn: {
    height: 46,
    paddingHorizontal: 16,
    borderRadius: Radii.md,
    backgroundColor: Palette.errorLight,
    alignItems: 'center',
    justifyContent: 'center',
  },
  voucherClearText: {
    ...Typography.captionMedium,
    color: Palette.error,
  },
  voucherPills: {
    gap: 8,
  },
  voucherChip: {
    backgroundColor: Palette.background,
    borderRadius: Radii.md,
    paddingHorizontal: 12,
    paddingVertical: 8,
    gap: 2,
    borderWidth: 1,
    borderColor: Palette.border,
  },
  voucherChipActive: {
    backgroundColor: Palette.primaryLight,
    borderColor: Palette.primary,
  },
  voucherChipCode: {
    ...Typography.captionMedium,
    color: Palette.primary,
    fontWeight: '700',
  },
  voucherChipDesc: {
    ...Typography.small,
    color: Palette.textSecondary,
  },
  orderItemsList: {
    gap: 12,
  },
  orderItemRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
  },
  orderItemCover: {
    width: 48,
    aspectRatio: 0.68,
    borderRadius: Radii.sm,
    backgroundColor: Palette.surfaceMuted,
  },
  orderItemTitle: {
    ...Typography.bodyMedium,
    color: Palette.textPrimary,
    fontSize: 13.5,
  },
  orderItemMeta: {
    ...Typography.caption,
    color: Palette.textSecondary,
  },
  orderItemTotal: {
    ...Typography.title,
    fontSize: 14,
    color: Palette.textPrimary,
  },
  divider: {
    height: 1,
    backgroundColor: Palette.borderSubtle,
  },
  costRows: {
    gap: 8,
  },
  costRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
  },
  costLabel: {
    ...Typography.body,
    color: Palette.textSecondary,
  },
  costValue: {
    ...Typography.bodyMedium,
    color: Palette.textPrimary,
  },
  finalTotalRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    paddingTop: 4,
  },
  finalTotalLabel: {
    ...Typography.h3,
    color: Palette.textPrimary,
  },
  finalTotalValue: {
    ...Typography.h2,
    color: Palette.primary,
  },
  bottomBar: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
    paddingHorizontal: 16,
    paddingTop: 12,
    backgroundColor: Palette.surface,
    borderTopWidth: 1,
    borderTopColor: Palette.borderSubtle,
    ...Shadows.floating,
  },
  bottomTotalLabel: {
    ...Typography.caption,
    color: Palette.textSecondary,
  },
  bottomTotalValue: {
    ...Typography.h2,
    fontSize: 19,
    color: Palette.primary,
  },
});

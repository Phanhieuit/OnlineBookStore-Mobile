import React, { useMemo } from 'react';
import { FlatList, Pressable, StyleSheet, Text, View } from 'react-native';
import { router } from 'expo-router';
import { SafeAreaView } from 'react-native-safe-area-context';
import { ArrowRight, Check, ShoppingBag, Truck } from 'lucide-react-native';

import { CartItemCard } from '@/components/cart/CartItemCard';
import { EmptyState } from '@/components/common/EmptyState';
import { PrimaryButton } from '@/components/common/PrimaryButton';
import { showToast } from '@/components/common/ToastBanner';
import { Palette, Radii, Shadows, Typography } from '@/constants/theme';
import { computeCartSummary, useCartStore } from '@/store/cartStore';
import { useCartCatalog } from '@/hooks/useCartCatalog';
import { formatCurrency } from '@/utils/format';

export default function CartScreen() {
  useCartCatalog();
  const items = useCartStore((s) => s.items);
  const appliedVoucherCode = useCartStore((s) => s.appliedVoucherCode);
  const toggleSelectItem = useCartStore((s) => s.toggleSelectItem);
  const toggleSelectAll = useCartStore((s) => s.toggleSelectAll);
  const updateQuantity = useCartStore((s) => s.updateQuantity);
  const removeItem = useCartStore((s) => s.removeItem);

  const appliedVoucher = useCartStore((s) => s.appliedVoucher);
  const summary = useMemo(
    () => computeCartSummary(items, appliedVoucherCode, appliedVoucher),
    [items, appliedVoucherCode, appliedVoucher]
  );

  const allSelected = items.length > 0 && items.every((i) => i.selected);
  const freeShipProgress = Math.min(
    1,
    summary.subtotal / summary.freeShippingThreshold
  );

  const handleCheckout = () => {
    if (summary.selectedItems.length === 0) {
      showToast('Vui lòng chọn ít nhất một sản phẩm để thanh toán', 'error');
      return;
    }
    router.push('/checkout');
  };

  return (
    <SafeAreaView edges={['top']} style={styles.safe}>
      <View style={styles.header}>
        <Text style={styles.title}>Giỏ hàng</Text>
        <Text style={styles.subtitle}>
          {summary.totalQuantity} sản phẩm trong giỏ
        </Text>
      </View>

      {items.length === 0 ? (
        <EmptyState
          title="Giỏ hàng của bạn đang trống"
          description="Hãy chọn những cuốn sách truyền cảm hứng và thêm vào giỏ hàng nhé."
          icon={<ShoppingBag size={34} color={Palette.primary} strokeWidth={1.7} />}
          actionLabel="Mua sắm ngay"
          onAction={() => router.push('/books')}
        />
      ) : (
        <>
          <FlatList
            data={items}
            keyExtractor={(item) => item.book.id}
            showsVerticalScrollIndicator={false}
            contentContainerStyle={styles.listContent}
            ListHeaderComponent={
              <View style={styles.listHeader}>
                {/* Free ship banner */}
                <View style={styles.shippingCard}>
                  <View style={styles.shippingTop}>
                    <Truck size={17} color={Palette.primary} />
                    <Text style={styles.shippingText}>
                      {summary.remainingForFreeShip > 0
                        ? `Mua thêm ${formatCurrency(summary.remainingForFreeShip)} để được Miễn phí vận chuyển`
                        : 'Đơn hàng của bạn đã được Miễn phí vận chuyển!'}
                    </Text>
                  </View>
                  <View style={styles.progressTrack}>
                    <View
                      style={[
                        styles.progressFill,
                        { width: `${Math.round(freeShipProgress * 100)}%` },
                      ]}
                    />
                  </View>
                </View>

                {/* Select all row */}
                <View style={styles.selectAllRow}>
                  <Pressable
                    onPress={() => toggleSelectAll(!allSelected)}
                    style={styles.selectAllBtn}
                  >
                    <View
                      style={[styles.checkbox, allSelected && styles.checkboxActive]}
                    >
                      {allSelected ? (
                        <Check size={13} color={Palette.white} strokeWidth={3} />
                      ) : null}
                    </View>
                    <Text style={styles.selectAllText}>
                      Chọn tất cả ({items.length})
                    </Text>
                  </Pressable>

                  <Text style={styles.selectedInfo}>
                    Đã chọn {summary.selectedCount} cuốn
                  </Text>
                </View>
              </View>
            }
            renderItem={({ item }) => (
              <CartItemCard
                item={item}
                onToggleSelect={() => toggleSelectItem(item.book.id)}
                onUpdateQuantity={(qty) => updateQuantity(item.book.id, qty)}
                onRemove={() => {
                  removeItem(item.book.id);
                  showToast(`Đã xóa "${item.book.title}" khỏi giỏ hàng`);
                }}
              />
            )}
          />

          {/* Summary Card */}
          <View style={styles.summaryCard}>
            <View style={styles.summaryRows}>
              <SummaryRow
                label="Tổng tiền hàng"
                value={formatCurrency(summary.subtotal)}
              />
              {summary.catalogSavings > 0 ? (
                <SummaryRow
                  label="Tiết kiệm từ giá bìa"
                  value={`-${formatCurrency(summary.catalogSavings)}`}
                  valueColor={Palette.success}
                />
              ) : null}
              {summary.voucherDiscount > 0 ? (
                <SummaryRow
                  label={`Mã giảm giá (${appliedVoucherCode})`}
                  value={`-${formatCurrency(summary.voucherDiscount)}`}
                  valueColor={Palette.success}
                />
              ) : null}
              <SummaryRow
                label="Phí vận chuyển dự kiến"
                value={
                  summary.selectedItems.length === 0
                    ? '0 đ'
                    : summary.shippingFee === 0
                    ? 'Miễn phí'
                    : formatCurrency(summary.shippingFee)
                }
                valueColor={
                  summary.shippingFee === 0 && summary.selectedItems.length > 0
                    ? Palette.success
                    : undefined
                }
              />
            </View>

            <View style={styles.totalDivider} />

            <View style={styles.totalRow}>
              <View>
                <Text style={styles.totalLabel}>Tổng thanh toán</Text>
                <Text style={styles.totalHint}>Đã bao gồm VAT</Text>
              </View>
              <Text style={styles.totalValue}>{formatCurrency(summary.total)}</Text>
            </View>

            <PrimaryButton
              title={`Tiến hành thanh toán (${summary.selectedCount})`}
              onPress={handleCheckout}
              disabled={summary.selectedItems.length === 0}
              icon={<ArrowRight size={18} color={Palette.white} />}
            />
          </View>
        </>
      )}
    </SafeAreaView>
  );
}

function SummaryRow({
  label,
  value,
  valueColor,
}: {
  label: string;
  value: string;
  valueColor?: string;
}) {
  return (
    <View style={styles.summaryRow}>
      <Text style={styles.summaryLabel}>{label}</Text>
      <Text
        style={[
          styles.summaryValue,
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
  header: {
    paddingHorizontal: 16,
    paddingTop: 12,
    paddingBottom: 12,
  },
  title: {
    ...Typography.h1,
    color: Palette.textPrimary,
  },
  subtitle: {
    ...Typography.body,
    color: Palette.textSecondary,
    marginTop: 2,
  },
  listContent: {
    paddingHorizontal: 16,
    paddingBottom: 20,
    gap: 12,
  },
  listHeader: {
    gap: 12,
    marginBottom: 4,
  },
  shippingCard: {
    backgroundColor: Palette.primaryLight,
    borderRadius: Radii.lg,
    padding: 13,
    gap: 8,
  },
  shippingTop: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
  },
  shippingText: {
    flex: 1,
    ...Typography.captionMedium,
    color: Palette.primaryDark,
  },
  progressTrack: {
    height: 6,
    borderRadius: Radii.pill,
    backgroundColor: 'rgba(201,107,69,0.2)',
    overflow: 'hidden',
  },
  progressFill: {
    height: '100%',
    backgroundColor: Palette.primary,
    borderRadius: Radii.pill,
  },
  selectAllRow: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingHorizontal: 4,
  },
  selectAllBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
  },
  checkbox: {
    width: 21,
    height: 21,
    borderRadius: 7,
    borderWidth: 1.5,
    borderColor: Palette.border,
    backgroundColor: Palette.surface,
    alignItems: 'center',
    justifyContent: 'center',
  },
  checkboxActive: {
    backgroundColor: Palette.primary,
    borderColor: Palette.primary,
  },
  selectAllText: {
    ...Typography.bodyMedium,
    color: Palette.textPrimary,
  },
  selectedInfo: {
    ...Typography.caption,
    color: Palette.textSecondary,
  },
  summaryCard: {
    backgroundColor: Palette.surface,
    borderTopLeftRadius: 24,
    borderTopRightRadius: 24,
    paddingHorizontal: 18,
    paddingTop: 16,
    paddingBottom: 16,
    gap: 12,
    ...Shadows.floating,
  },
  summaryRows: {
    gap: 7,
  },
  summaryRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
  },
  summaryLabel: {
    ...Typography.body,
    color: Palette.textSecondary,
  },
  summaryValue: {
    ...Typography.bodyMedium,
    color: Palette.textPrimary,
  },
  totalDivider: {
    height: 1,
    backgroundColor: Palette.borderSubtle,
  },
  totalRow: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
  },
  totalLabel: {
    ...Typography.h3,
    color: Palette.textPrimary,
  },
  totalHint: {
    ...Typography.small,
    color: Palette.textSecondary,
  },
  totalValue: {
    ...Typography.h1,
    fontSize: 21,
    color: Palette.primary,
  },
});
